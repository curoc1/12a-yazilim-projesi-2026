<?php
declare(strict_types=1);

namespace STS\Infrastructure;

final class Config
{
    public readonly string $dbPath;
    public readonly string $sessionsPath;
    public readonly string $backupsPath;

    public function __construct(
        public readonly string $root,
        public readonly string $runtime,
        public readonly int $lockAttempts = 10,
        public readonly int $lockSeconds = 600,
        public readonly int $sessionIdleSeconds = 900,
        public readonly float $workplaceWeight = 0.60,
        public readonly float $schoolWeight = 0.40,
        public readonly bool $showIllustrativeGrade = false,
        public readonly bool $cookieSecure = false,
    ) {
        if ($lockAttempts < 1 || $lockAttempts > 100
            || $lockSeconds < 1 || $lockSeconds > 86400
            || $sessionIdleSeconds < 1 || $sessionIdleSeconds > 86400) {
            throw new \InvalidArgumentException('Invalid authentication policy');
        }
        if (!is_finite($workplaceWeight) || !is_finite($schoolWeight)
            || $workplaceWeight < 0 || $schoolWeight < 0
            || abs($workplaceWeight + $schoolWeight - 1.0) > 0.000001) {
            throw new \InvalidArgumentException('Grade weights must sum to one');
        }

        $rootPath = realpath($root);
        if (!$rootPath || $rootPath !== $root) {
            throw new \InvalidArgumentException('Invalid application root');
        }

        $cleanRuntime = rtrim($runtime, '/');
        if ($cleanRuntime === '' || !str_starts_with($cleanRuntime, '/')
            || str_contains($cleanRuntime, '..') || str_contains($cleanRuntime, "\0")) {
            throw new \InvalidArgumentException('Invalid runtime directory');
        }
        if (is_link($cleanRuntime)) {
            throw new \InvalidArgumentException('Runtime symlinks are forbidden');
        }
        if (!is_dir($cleanRuntime) && !mkdir($cleanRuntime, 0700, true) && !is_dir($cleanRuntime)) {
            throw new \RuntimeException('Cannot create runtime directory');
        }

        $this->dbPath = $cleanRuntime . '/sts.sqlite';
        $this->sessionsPath = $cleanRuntime . '/sessions';
        $this->backupsPath = $cleanRuntime . '/backups';

        foreach ([$this->sessionsPath, $this->backupsPath] as $dir) {
            if (is_link($dir)) {
                throw new \InvalidArgumentException('Runtime symlinks are forbidden');
            }
            if (!is_dir($dir) && !mkdir($dir, 0700) && !is_dir($dir)) {
                throw new \RuntimeException('Cannot create runtime subdirectory');
            }
        }
    }

    public static function load(string $root): self
    {
        $root = realpath($root) ?: throw new \InvalidArgumentException('Invalid app root');
        $defaultsFile = $root . '/config/defaults.php';
        $defaults = is_file($defaultsFile) ? (array) require $defaultsFile : [];

        $intEnv = static function (string $key, int $default): int {
            $value = getenv($key);
            if ($value === false || $value === '') {
                return $default;
            }
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                throw new \InvalidArgumentException('Invalid integer configuration: ' . $key);
            }
            return (int) $value;
        };

        $boolEnv = static function (string $key, bool $default): bool {
            $value = getenv($key);
            if ($value === false || $value === '') {
                return $default;
            }
            if ($value === '0' || strtolower($value) === 'false') {
                return false;
            }
            if ($value === '1' || strtolower($value) === 'true') {
                return true;
            }
            throw new \InvalidArgumentException('Invalid boolean configuration: ' . $key);
        };

        $floatEnv = static function (string $key, float $default): float {
            $value = getenv($key);
            if ($value === false || $value === '') {
                return $default;
            }
            if (!is_numeric($value)) {
                throw new \InvalidArgumentException('Invalid numeric configuration: ' . $key);
            }
            return (float) $value;
        };

        $runtimeEnv = getenv('STS_RUNTIME');
        $runtime = ($runtimeEnv !== false && $runtimeEnv !== '') ? $runtimeEnv : ($root . '/runtime');

        return new self(
            root: $root,
            runtime: rtrim($runtime, '/'),
            lockAttempts: $intEnv('STS_LOCK_ATTEMPTS', (int) ($defaults['lock_attempts'] ?? 10)),
            lockSeconds: $intEnv('STS_LOCK_SECONDS', (int) ($defaults['lock_seconds'] ?? 600)),
            sessionIdleSeconds: $intEnv('STS_SESSION_IDLE_SECONDS', (int) ($defaults['session_idle_seconds'] ?? 900)),
            workplaceWeight: $floatEnv('STS_WORKPLACE_WEIGHT', (float) ($defaults['workplace_weight'] ?? 0.60)),
            schoolWeight: $floatEnv('STS_SCHOOL_WEIGHT', (float) ($defaults['school_weight'] ?? 0.40)),
            showIllustrativeGrade: $boolEnv('STS_SHOW_ILLUSTRATIVE_GRADE', (bool) ($defaults['show_illustrative_grade'] ?? false)),
            cookieSecure: $boolEnv('STS_COOKIE_SECURE', (bool) ($defaults['cookie_secure'] ?? false)),
        );
    }

    public function smtpPasswordFile(): string
    {
        $path = getenv('STS_SMTP_APP_PASSWORD_FILE', true);
        if (is_string($path) && $path !== '') {
            return $path;
        }

        return $this->runtime . '/smtp-password';
    }

    public static function accountLoginUrl(): string
    {
        $url = getenv('STS_ACCOUNT_LOGIN_URL', true);
        if (is_string($url) && preg_match('#^https://(?:[a-z0-9-]+\.)*stajtakipsistemi\.com/login$#D', $url) === 1) {
            return $url;
        }

        return 'https://stajtakipsistemi.com/login';
    }
}
