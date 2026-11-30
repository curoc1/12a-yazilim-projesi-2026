<?php
declare(strict_types=1);

namespace STS\Infrastructure;

use STS\Domain\Problem;

final class TeacherMailRateLimit
{
    private const PER_TEACHER_SECONDS = 120;
    private const WINDOW_SECONDS = 3600;
    private const MAX_ATTEMPTS = 20;

    public function __construct(private readonly string $runtime) {}

    public function reserve(int $teacherId, int $now): void
    {
        $path = $this->runtime . '/teacher-enrollment-mail.json';
        $lock = @fopen($path . '.lock', 'c');
        if ($lock === false) {
            throw new \RuntimeException('Teacher mail rate limit lock unavailable.');
        }

        try {
            if (!@flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Teacher mail rate limit lock failed.');
            }
            clearstatcache(true, $path);
            $stored = file_exists($path) ? @file_get_contents($path, false, null, 0, 4096) : '[]';
            $records = is_string($stored) ? json_decode($stored, true) : null;
            if (!is_array($records) || !array_is_list($records)) {
                throw new \RuntimeException('Teacher mail rate limit state invalid.');
            }

            $recent = [];
            foreach ($records as $record) {
                if (!is_int($record[0] ?? null) || !is_int($record[1] ?? null)) {
                    throw new \RuntimeException('Teacher mail rate limit record invalid.');
                }
                [$id, $attemptedAt] = $record;
                if ($now - $attemptedAt >= self::WINDOW_SECONDS) {
                    continue;
                }
                if ($id === $teacherId && $now - $attemptedAt < self::PER_TEACHER_SECONDS) {
                    throw new Problem('Bu öğretmene yeniden e-posta göndermek için son denemeden sonra 2 dakika bekleyin.', 429);
                }
                $recent[] = $record;
            }
            if (count($recent) >= self::MAX_ATTEMPTS) {
                throw new Problem('Saatlik e-posta gönderim sınırına ulaşıldı. Daha sonra yeniden deneyin.', 429);
            }

            // Reserve before SMTP and publish atomically while the separate lock is held.
            $recent[] = [$teacherId, $now];
            $encoded = json_encode($recent, JSON_THROW_ON_ERROR);
            $pending = $path . '.tmp';
            if (@file_put_contents($pending, $encoded) !== strlen($encoded) || !@rename($pending, $path)) {
                throw new \RuntimeException('Teacher mail rate limit state could not be saved.');
            }
        } finally {
            fclose($lock);
        }
    }
}
