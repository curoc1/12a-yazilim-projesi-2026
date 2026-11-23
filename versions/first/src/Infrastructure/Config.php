<?php
declare(strict_types=1);
namespace STS\Infrastructure;

final class Config
{
    public readonly string $database;
    public readonly string $sessionPath;
    public function __construct(
        public readonly string $root,
        public readonly string $runtime,
        public readonly int $lockAttempts = 10,
        public readonly int $lockSeconds = 600,
        public readonly int $idleSeconds = 900,
        public readonly float $workplaceWeight = 0.6,
        public readonly float $schoolWeight = 0.4,
        public readonly bool $showIllustrativeGrade = false,
        public readonly bool $cookieSecure = false,
    ) {
        if ($lockAttempts < 1 || $lockAttempts > 100 || $lockSeconds < 1 || $lockSeconds > 86400 || $idleSeconds < 1 || $idleSeconds > 86400) {
            throw new \InvalidArgumentException('Invalid authentication policy');
        }
        if (!is_finite($workplaceWeight) || !is_finite($schoolWeight) || $workplaceWeight < 0 || $schoolWeight < 0 || abs($workplaceWeight + $schoolWeight - 1) > 0.000001) {
            throw new \InvalidArgumentException('Grade weights must sum to one');
        }
        $rootPath = realpath($root);
        if (!$rootPath || $rootPath !== $root || !str_starts_with($runtime, $root.'/runtime/') || str_contains($runtime, '..') || str_contains($runtime, "\0")) {
            throw new \InvalidArgumentException('Runtime must be inside application runtime directory');
        }
        $cursor = $root;
        foreach (explode('/', substr($runtime, strlen($root) + 1)) as $part) {
            if ($part === '') { throw new \InvalidArgumentException('Invalid runtime path'); }
            $cursor .= '/'.$part;
            if (is_link($cursor)) { throw new \InvalidArgumentException('Runtime symlinks are forbidden'); }
            if (!is_dir($cursor) && !mkdir($cursor, 0700)) { throw new \RuntimeException('Cannot create runtime directory'); }
        }
        $this->database = $runtime.'/sts.sqlite';
        $this->sessionPath = $runtime.'/sessions';
        if (!is_dir($this->sessionPath) && !mkdir($this->sessionPath, 0700)) { throw new \RuntimeException('Cannot create sessions'); }
    }
    public static function load(string $root): self
    {
        $root = realpath($root) ?: throw new \InvalidArgumentException('Invalid app root');
        $number = static function (string $key, int $default): int {
            $value = getenv($key);
            if ($value === false || $value === '') { return $default; }
            if (filter_var($value, FILTER_VALIDATE_INT) === false) { throw new \InvalidArgumentException('Invalid integer configuration'); }
            return (int)$value;
        };
        $boolean = static function (string $key): bool {
            $value = getenv($key);
            if ($value === false || $value === '' || $value === '0') { return false; }
            if ($value === '1') { return true; }
            throw new \InvalidArgumentException('Invalid boolean configuration');
        };
        $weight = static function (string $key, float $default): float {
            $value = getenv($key);
            if ($value === false || $value === '') { return $default; }
            if (!is_numeric($value)) { throw new \InvalidArgumentException('Invalid grade configuration'); }
            return (float)$value;
        };
        return new self($root, getenv('STS_DATA_DIR') ?: $root.'/runtime/app', $number('STS_LOCK_ATTEMPTS',10), $number('STS_LOCK_SECONDS',600), $number('STS_IDLE_SECONDS',900), $weight('STS_WORKPLACE_WEIGHT',0.6), $weight('STS_SCHOOL_WEIGHT',0.4), $boolean('STS_SHOW_ILLUSTRATIVE_GRADE'), $boolean('STS_COOKIE_SECURE'));
    }
    public function containedPath(string $path): string
    {
        if (!str_starts_with($path, $this->root.'/runtime/') || str_contains($path, '..') || str_contains($path, "\0") || is_link($path)) {
            throw new \InvalidArgumentException('Path must be inside application runtime');
        }
        $parent = realpath(dirname($path));
        if (!$parent || !str_starts_with($parent.'/', $this->root.'/runtime/')) { throw new \InvalidArgumentException('Invalid destination parent'); }
        return $parent.'/'.basename($path);
    }
}
