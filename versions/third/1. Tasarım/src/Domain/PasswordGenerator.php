<?php
declare(strict_types=1);

namespace STS\Domain;

final class PasswordGenerator
{
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const LOWER = 'abcdefghjkmnpqrstuvwxyz';
    private const DIGITS = '23456789';
    private const ALL = self::UPPER . self::LOWER . self::DIGITS;

    public static function generate(int $length = 8): string
    {
        if ($length < 8 || $length > 72) {
            throw new Problem('Üretilecek parola uzunluğu 8 ile 72 arasında olmalıdır.');
        }

        $chars = [
            self::pick(self::UPPER),
            self::pick(self::LOWER),
            self::pick(self::DIGITS),
        ];

        for ($i = count($chars); $i < $length; ++$i) {
            $chars[] = self::pick(self::ALL);
        }

        // CSPRNG Fisher-Yates shuffle
        for ($i = count($chars) - 1; $i > 0; --$i) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        $password = implode('', $chars);
        if (str_starts_with($password, '0')) {
            $password[0] = self::pick(self::UPPER);
        }
        return $password;
    }

    private static function pick(string $alphabet): string
    {
        return $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
}
