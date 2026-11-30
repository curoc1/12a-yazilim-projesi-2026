<?php
declare(strict_types=1);

namespace STS\School;

use PDO;
use STS\Domain\Problem;
use STS\Infrastructure\{Audit, Database};

final class StudentPhotos
{
    private const MAX_UPLOAD = 2 * 1024 * 1024;
    private const MAX_PHOTO = 512 * 1024;

    public function __construct(private Database $db, private Audit $audit, private string $root) {}

    public function exists(int $studentId): bool
    {
        return $this->db->one('SELECT 1 FROM student_profile_photos WHERE student_id = ?', [$studentId]) !== null;
    }

    public function jpeg(int $studentId): string
    {
        $row = $this->db->one('SELECT jpeg FROM student_profile_photos WHERE student_id = ?', [$studentId]);
        return $row['jpeg'] ?? throw new Problem('Bu öğrenci için profil fotoğrafı yok.', 404);
    }

    public function save(int $actorId, int $studentId, array $upload): void
    {
        $jpeg = $this->normalize($upload);
        $this->db->transaction(function () use ($actorId, $studentId, $jpeg): void {
            $statement = $this->db->pdo->prepare('
                INSERT INTO student_profile_photos (student_id, jpeg) VALUES (?, ?)
                ON CONFLICT (student_id) DO UPDATE SET jpeg = excluded.jpeg
            ');
            $statement->bindValue(1, $studentId, PDO::PARAM_INT);
            $statement->bindValue(2, $jpeg, PDO::PARAM_LOB);
            $statement->execute();
            $this->audit->record($actorId, 'student_photo_saved', 'student', $studentId);
        });
    }

    public function remove(int $actorId, int $studentId): void
    {
        $this->db->transaction(function () use ($actorId, $studentId): void {
            if ($this->db->execute('DELETE FROM student_profile_photos WHERE student_id = ?', [$studentId]) > 0) {
                $this->audit->record($actorId, 'student_photo_removed', 'student', $studentId);
            }
        });
    }

    private function normalize(array $upload): string
    {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new Problem('Profil fotoğrafı en fazla 2 MB olabilir.', 422);
        }
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new Problem('Önce bir fotoğraf seçin.', 422);
        }
        $path = $upload['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new Problem('Dosya yüklenemedi. Lütfen tekrar deneyin.', 422);
        }
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_UPLOAD) {
            throw new Problem('2 MB sınırını aşmayan bir fotoğraf seçin.', 422);
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new Problem('JPG, PNG veya WebP biçiminde bir fotoğraf seçin.', 422);
        }

        $python = $this->root . '/.photo-venv/bin/python';
        if (!is_executable($python)) {
            throw new Problem('Fotoğraf işleme şu anda kullanılamıyor.', 503);
        }
        $command = ['/usr/bin/timeout', '--kill-after=1s', '8s', $python, '-I', $this->root . '/bin/normalize-profile-photo.py', $path];
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new Problem('Fotoğraf işleme şu anda kullanılamıyor.', 503);
        }
        $jpeg = stream_get_contents($pipes[1], self::MAX_PHOTO + 1);
        fclose($pipes[1]);
        $exit = proc_close($process);
        if ($exit === 2) {
            throw new Problem('En fazla 4096 × 4096 piksel boyutunda, hareketsiz bir fotoğraf seçin.', 422);
        }
        if ($exit === 3) {
            throw new Problem('Fotoğraf okunamadı. Başka bir JPG, PNG veya WebP dosyası seçin.', 422);
        }
        if ($exit !== 0 || $jpeg === false || strlen($jpeg) > self::MAX_PHOTO || !str_starts_with($jpeg, "\xff\xd8\xff")) {
            throw new Problem('Fotoğraf işlenemedi. Lütfen başka bir fotoğrafla tekrar deneyin.', 503);
        }
        return $jpeg;
    }
}
