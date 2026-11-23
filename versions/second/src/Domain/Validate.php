<?php
declare(strict_types=1);

namespace STS\Domain;

final class Validate
{
    public static function text(mixed $v, string $label, int $max = 200, bool $required = true): string
    {
        if (!is_scalar($v) && $v !== null) {
            throw new Problem($label . ' geçersiz.');
        }
        $text = trim((string) $v);
        if (($required && $text === '') || strlen($text) > $max || !preg_match('//u', $text) || str_contains($text, "\0")) {
            throw new Problem($label . ' boş bırakılamaz veya uzunluk/biçim sınırını aşıyor.');
        }
        return $text;
    }

    public static function date(mixed $v): string
    {
        $date = self::text($v, 'Tarih', 10);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('UTC'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new Problem('Geçerli bir tarih giriniz.');
        }
        return $date;
    }

    public static function id(mixed $v): int
    {
        if (filter_var($v, FILTER_VALIDATE_INT) === false || (int) $v < 1) {
            throw new Problem('Geçersiz kayıt kimliği.');
        }
        return (int) $v;
    }

    public static function nonNegativeInt(mixed $v, string $label): int
    {
        if (filter_var($v, FILTER_VALIDATE_INT) === false || (int) $v < 0) {
            throw new Problem($label . ' sıfır veya pozitif tam sayı olmalıdır.');
        }
        return (int) $v;
    }

    public static function score(mixed $v): float
    {
        if (!is_scalar($v) || !is_numeric($v) || !is_finite((float) $v) || (float) $v < 0 || (float) $v > 100) {
            throw new Problem('Puan 0 ile 100 arasında olmalıdır.');
        }
        return (float) $v;
    }

    public static function phone10(mixed $v, string $label = 'Telefon', bool $required = true): string
    {
        if (!is_scalar($v) && $v !== null) {
            throw new Problem($label . ' geçersiz.');
        }
        $raw = trim((string) $v);
        if ($raw === '') {
            if ($required) {
                throw new Problem($label . ' boş bırakılamaz.');
            }
            return '';
        }
        if (str_contains($raw, "\0") || strlen($raw) > 40) {
            throw new Problem($label . ' geçersiz.');
        }
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', $raw) ?? '';
        if (str_starts_with($cleaned, '+90')) {
            $cleaned = substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '0090')) {
            $cleaned = substr($cleaned, 4);
        } elseif (strlen($cleaned) === 12 && str_starts_with($cleaned, '90')) {
            $cleaned = substr($cleaned, 2);
        }
        if (str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }
        if (preg_match('/^5[0-9]{9}$/', $cleaned) !== 1) {
            throw new Problem($label . ' başında 0 olmadan 5 ile başlayan 10 haneli numara olmalıdır (örn. 5061234567).');
        }
        return $cleaned;
    }

    public static function email(mixed $v, bool $required = true): ?string
    {
        if (!is_scalar($v) && $v !== null) {
            throw new Problem('Geçerli bir e-posta giriniz.');
        }
        $text = strtolower(trim((string) $v));
        if ($text === '') {
            if ($required) {
                throw new Problem('E-posta adresi zorunludur.');
            }
            return null;
        }
        if (strlen($text) > 200 || str_contains($text, "\0") || !filter_var($text, FILTER_VALIDATE_EMAIL)) {
            throw new Problem('Geçerli bir e-posta giriniz.');
        }
        return $text;
    }

    public static function username(mixed $v, string $label = 'Kullanıcı adı'): string
    {
        $username = strtolower(self::text($v, $label, 80));
        if (preg_match('/^[a-z0-9_.-]{3,80}$/D', $username) !== 1) {
            throw new Problem($label . ' 3–80 harf, rakam, nokta, tire veya alt çizgi içermelidir.');
        }
        return $username;
    }

    public static function password(string $password): string
    {
        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new Problem('Parola 8–72 karakter uzunluğunda olmalıdır.');
        }
        if (str_starts_with($password, '0')) {
            throw new Problem('Parola 0 (sıfır) karakteri ile başlayamaz.');
        }
        return $password;
    }
}
