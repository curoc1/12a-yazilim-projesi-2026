<?php
declare(strict_types=1);

namespace STS\Infrastructure;

use STS\Domain\Problem;

final class GmailSmtp
{
    private const HOST = 'smtp.gmail.com';
    private const ACCOUNT = 'stajtakipsistemidestek@gmail.com';
    private const SITE = 'stajtakipsistemi.com';

    private function __construct(#[\SensitiveParameter] private readonly string $password) {}

    public static function fromPasswordFile(string $path, string $publicRoot): self
    {
        $unavailable = new Problem('E-posta gönderimi henüz yapılandırılmamış. Sistem yöneticisine başvurun.', 503);
        $public = @realpath($publicRoot);
        $resolved = str_starts_with($path, '/') ? @realpath($path) : false;
        $parent = $resolved !== false ? @realpath(dirname($path)) : false;
        if ($public === false || $resolved === false || $parent === false || !@is_file($resolved)
            || str_starts_with($path, $publicRoot . '/') || str_starts_with($resolved, $public . '/')
            || str_starts_with($parent . '/', $public . '/')) {
            throw $unavailable;
        }

        $file = @fopen($resolved, 'rb');
        if ($file === false) {
            throw $unavailable;
        }
        try {
            $stat = @fstat($file);
            if ($stat === false || ($stat['mode'] & 0170077) !== 0100000) {
                throw $unavailable;
            }
            $content = @stream_get_contents($file, 128);
            $password = is_string($content) ? str_replace(' ', '', trim($content, " \r\n")) : '';
            if ($stat['size'] >= 128 || preg_match('/\A[A-Za-z0-9]{16}\z/', $password) !== 1) {
                throw $unavailable;
            }
            return new self($password);
        } finally {
            fclose($file);
        }
    }

    public static function acceptsRecipient(mixed $email): bool
    {
        return is_string($email) && strlen($email) <= 254
            && preg_match('/[\x00-\x20\x7f-\xff<>]/', $email) === 0
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Builds a formal, respectful Turkish onboarding / account notification email.
     *
     * @return array{subject: string, body: string}
     */
    public static function buildAccountMessage(array $ctx): array
    {
        $kind = (string) ($ctx['kind'] ?? 'resend_info');
        $fullName = trim((string) ($ctx['full_name'] ?? 'Kullanıcımız'));
        if ($fullName === '') {
            $fullName = 'Kullanıcımız';
        }
        $roleLabel = (string) ($ctx['role_label'] ?? 'Kullanıcı');
        $statusLabel = (string) ($ctx['status_label'] ?? 'Aktif');
        $schoolName = trim((string) ($ctx['school_name'] ?? ''));
        $departmentName = trim((string) ($ctx['department_name'] ?? ''));
        $workplaceName = trim((string) ($ctx['workplace_name'] ?? ''));
        $username = (string) ($ctx['username'] ?? '');
        $email = (string) ($ctx['email'] ?? '');
        $rawPhone = preg_replace('/\D+/', '', (string) ($ctx['phone'] ?? '')) ?? '';
        $phoneText = (strlen($rawPhone) === 10 && str_starts_with($rawPhone, '5'))
            ? substr($rawPhone, 0, 3) . ' ' . substr($rawPhone, 3, 3) . ' ' . substr($rawPhone, 6, 2) . ' ' . substr($rawPhone, 8, 2)
            : (trim((string) ($ctx['phone'] ?? '')) !== '' ? trim((string) $ctx['phone']) : 'Belirtilmemiş');
        $plainPassword = isset($ctx['plain_password']) && is_string($ctx['plain_password']) && $ctx['plain_password'] !== ''
            ? $ctx['plain_password']
            : null;
        $siteUrl = (string) ($ctx['site_url'] ?? ('https://' . self::SITE . '/login'));

        $subject = match ($kind) {
            'account_created' => 'Staj Takip Sistemi — Hesabınız Oluşturuldu (' . $roleLabel . ')',
            'password_reset', 'resend_with_reset' => 'Staj Takip Sistemi — Parolanız Güncellendi (' . $roleLabel . ')',
            default => 'Staj Takip Sistemi — Hesap Bilgileriniz (' . $roleLabel . ')',
        };

        $intro = match ($kind) {
            'account_created' => 'Staj Takip Sistemi üzerinde ' . $roleLabel . ' hesabınız başarıyla oluşturulmuştur ve şu anda kullanıma hazırdır.',
            'password_reset', 'resend_with_reset' => 'Staj Takip Sistemi hesabınız için yeni bir geçici parola tanımlanmıştır. Önceki açık oturumlarınız güvenlik amacıyla sonlandırılmıştır.',
            default => 'Staj Takip Sistemi üzerindeki kayıtlı hesap bilgileriniz aşağıda bilgilerinize sunulmuştur.',
        };

        $operation = match ($kind) {
            'account_created' => 'Yeni hesap açıldı',
            'password_reset', 'resend_with_reset' => 'Parola yenilendi',
            default => 'Hesap bilgileri paylaşıldı',
        };

        $lines = [
            'Sayın ' . $fullName . ',',
            '',
            $intro,
            '',
            '--- Hesap ve Yetki Özeti ---',
            'İşlem             : ' . $operation,
            'Ad Soyad          : ' . $fullName,
            'Rol               : ' . $roleLabel,
            'Hesap Durumu      : ' . $statusLabel,
        ];
        if ($schoolName !== '') {
            $lines[] = 'Okul              : ' . $schoolName;
        }
        if ($departmentName !== '') {
            $lines[] = 'Alan / Bölüm      : ' . $departmentName;
        }
        if ($workplaceName !== '') {
            $lines[] = 'İşletme           : ' . $workplaceName;
        }
        $lines[] = 'Kullanıcı Adı     : ' . $username;
        $lines[] = 'Kayıtlı E-posta   : ' . $email;
        $lines[] = 'Kayıtlı Telefon   : ' . $phoneText;
        if ($plainPassword !== null) {
            $lines[] = 'Geçici Şifreniz   : ' . $plainPassword;
        } else {
            $lines[] = 'Parola Bilgisi    : Mevcut parolanız güvenlik gereği e-postada tekrar paylaşılmamaktadır. Parolanızı unuttuysanız okul yöneticinizden parola sıfırlama talep edebilirsiniz.';
        }
        $lines[] = 'Giriş Adresi      : ' . $siteUrl;
        $lines[] = '';
        $lines[] = 'Bu e-posta bilgi güvenliği kapsamında sistem tarafından otomatik olarak iletilmiştir. Beklemediğiniz bir bildirim aldıysanız lütfen okul yöneticiniz ile iletişime geçiniz.';
        $lines[] = '';
        $lines[] = 'Saygılarımızla,';
        $lines[] = 'Staj Takip Sistemi Yönetimi';

        return [
            'subject' => $subject,
            'body' => implode("\r\n", $lines) . "\r\n",
        ];
    }

    public function sendTeacherEnrollment(string $recipient): void
    {
        if (!self::acceptsRecipient($recipient)) {
            throw new Problem('Öğretmenin kayıtlı e-posta adresi geçersiz.');
        }

        $body = "Merhaba,\r\n\r\nStaj Takip Sistemi koordinatör öğretmen hesabınız kullanıma hazır.\r\n"
            . 'Giriş yapmak için https://' . self::SITE . " adresini ziyaret edin.\r\n"
            . "Giriş bilgilerinizi okul yöneticinizden güvenli bir kanaldan alabilirsiniz.\r\n\r\nİyi çalışmalar.\r\n";

        $this->sendFormattedMessage($recipient, 'Staj Takip Sistemi öğretmen hesabınız', $body);
    }

    public function sendFormattedMessage(string $recipient, string $subject, string $body): void
    {
        if (!self::acceptsRecipient($recipient)) {
            throw new Problem('Kayıtlı e-posta adresi geçersiz.');
        }

        $cleanSubject = str_replace(["\r", "\n", "\0"], ' ', trim($subject));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($cleanSubject !== '' ? $cleanSubject : 'Staj Takip Sistemi') . '?=';
        $normalizedBody = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $body));

        $message = implode("\r\n", [
            'From: Staj Takip Sistemi <' . self::ACCOUNT . '>',
            'To: <' . $recipient . '>',
            'Subject: ' . $encodedSubject,
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . self::SITE . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($normalizedBody), 76, "\r\n") . '.',
        ]);

        $deadline = hrtime(true) + 15_000_000_000;
        $socket = $this->openAuthenticatedSocket($deadline);
        try {
            $this->command($socket, 'MAIL FROM:<' . self::ACCOUNT . '>', [250], $deadline);
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251], $deadline);
            $this->command($socket, 'DATA', [354], $deadline);
            try {
                $this->command($socket, $message, [250], $deadline);
            } catch (SmtpRejected $error) {
                throw $error;
            } catch (\Throwable $error) {
                throw new SmtpDeliveryUncertain('SMTP teslim sonucu doğrulanamadı.', 0, $error);
            }
            @fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    public function verifyAuthentication(): void
    {
        $socket = $this->openAuthenticatedSocket(hrtime(true) + 15_000_000_000);
        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
    }

    /** @return resource */
    private function openAuthenticatedSocket(int $deadline)
    {
        $context = stream_context_create(['ssl' => [
            'peer_name' => self::HOST,
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ]]);
        $ipv4 = gethostbyname(self::HOST);
        if (filter_var($ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new \RuntimeException('SMTP DNS resolution failed.');
        }
        $socket = @stream_socket_client('tcp://' . $ipv4 . ':587', $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new \RuntimeException('SMTP connection failed.');
        }

        try {
            $this->expect($socket, [220], $deadline);
            $this->command($socket, 'EHLO ' . self::SITE, [250], $deadline);
            $this->command($socket, 'STARTTLS', [220], $deadline);
            $this->setTimeout($socket, $deadline);
            $tls = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            if (@stream_socket_enable_crypto($socket, true, $tls) !== true) {
                throw new \RuntimeException('SMTP TLS negotiation failed.');
            }

            $this->command($socket, 'EHLO ' . self::SITE, [250], $deadline);
            $this->command($socket, 'AUTH PLAIN ' . base64_encode("\0" . self::ACCOUNT . "\0" . $this->password), [235], $deadline);
            return $socket;
        } catch (\Throwable $error) {
            fclose($socket);
            throw $error;
        }
    }

    private function command($socket, #[\SensitiveParameter] string $command, array $expected, int $deadline): void
    {
        $this->setTimeout($socket, $deadline);
        $line = $command . "\r\n";
        if (@fwrite($socket, $line) !== strlen($line)) {
            throw new \RuntimeException('SMTP write failed.');
        }
        $this->expect($socket, $expected, $deadline);
    }

    private function expect($socket, array $expected, int $deadline): void
    {
        $code = null;
        for ($i = 0; $i < 32; ++$i) {
            $this->setTimeout($socket, $deadline);
            $line = @fgets($socket, 513);
            if ($line === false || preg_match('/\A([0-9]{3})([- ]?)[^\r\n]*\r\n\z/', $line, $match) !== 1
                || ($code !== null && $match[1] !== $code)) {
                throw new \RuntimeException('SMTP rejected the request or did not respond.');
            }
            if (!in_array((int) $match[1], $expected, true)) {
                if (in_array($match[1][0], ['4', '5'], true)) {
                    throw new SmtpRejected('SMTP rejected the request.');
                }
                throw new \RuntimeException('Unexpected SMTP response.');
            }
            $code = $match[1];
            if ($match[2] !== '-') {
                return;
            }
        }
        throw new \RuntimeException('SMTP reply exceeded the line limit.');
    }

    private function setTimeout($socket, int $deadline): void
    {
        $remaining = intdiv($deadline - hrtime(true), 1000);
        if ($remaining <= 0) {
            throw new \RuntimeException('SMTP timed out.');
        }
        $timeout = min($remaining, 5_000_000);
        stream_set_timeout($socket, intdiv($timeout, 1_000_000), $timeout % 1_000_000);
    }
}
