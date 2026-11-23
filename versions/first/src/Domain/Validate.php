<?php
declare(strict_types=1);
namespace STS\Domain;
final class Validate
{
    public static function text(mixed $v, string $label, int $max = 200, bool $required = true): string
    {
        if (!is_scalar($v) && $v !== null) { throw new Problem($label.' geçersiz.'); }
        $text = trim((string)$v);
        if (($required && $text === '') || strlen($text) > $max || !preg_match('//u', $text) || str_contains($text, "\0")) {
            throw new Problem($label.' boş bırakılamaz veya uzunluk/biçim sınırını aşıyor.');
        }
        return $text;
    }
    public static function date(mixed $v): string
    {
        $date = self::text($v, 'Tarih', 10);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('UTC'));
        if (!$parsed || $parsed->format('Y-m-d') !== $date) { throw new Problem('Geçerli bir tarih giriniz.'); }
        return $date;
    }
    public static function id(mixed $v): int
    {
        if (filter_var($v, FILTER_VALIDATE_INT) === false || (int)$v < 1) { throw new Problem('Geçersiz kayıt kimliği.'); }
        return (int)$v;
    }
    public static function score(mixed $v): float
    {
        if (!is_scalar($v) || !is_numeric($v) || !is_finite((float)$v) || (float)$v < 0 || (float)$v > 100) {
            throw new Problem('Puan 0 ile 100 arasında olmalıdır.');
        }
        return (float)$v;
    }
    public static function password(string $password): string
    {
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new Problem('Parola 12–72 bayt uzunluğunda olmalıdır.');
        }
        return $password;
    }
}
