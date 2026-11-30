<?php
declare(strict_types=1);

namespace STS\Tests;

require_once dirname(__DIR__) . '/bootstrap.php';

use STS\Application;
use STS\Domain\Problem;
use STS\Infrastructure\Config;
use STS\Shared\Clock;

final class TestClock implements Clock
{
    public function __construct(private int $now = 1793000000) {}

    public function now(): int
    {
        return $this->now;
    }

    public function set(int $timestamp): void
    {
        $this->now = $timestamp;
    }

    public function advance(int $seconds): void
    {
        $this->now += $seconds;
    }
}

final class TestEnv
{
    public readonly Application $app;
    public readonly TestClock $clock;
    public readonly string $runtime;
    public readonly array $admin;

    public function __construct(
        int $initialTimestamp = 1793000000,
        bool $bootstrapAdmin = true,
        bool $showIllustrativeGrade = false,
        ?callable $mailSender = null,
    ) {
        $root = realpath(dirname(__DIR__));
        if ($root === false) {
            throw new \RuntimeException('Cannot resolve ThirdVersion root.');
        }

        $this->runtime = sys_get_temp_dir() . '/sts-v3-test-' . getmypid() . '-' . bin2hex(random_bytes(6));
        $this->clock = new TestClock($initialTimestamp);

        $config = new Config(
            root: $root,
            runtime: $this->runtime,
            lockAttempts: 10,
            lockSeconds: 600,
            sessionIdleSeconds: 900,
            workplaceWeight: 0.60,
            schoolWeight: 0.40,
            showIllustrativeGrade: $showIllustrativeGrade,
            cookieSecure: false,
        );

        $this->app = Application::boot($config, $this->clock, $mailSender);

        if ($bootstrapAdmin) {
            $adminId = $this->app->admin->bootstrapAdmin('admin', 'admin@example.test', 'AdminPass123');
            $admin = $this->app->auth->user($adminId);
            if ($admin === null) {
                throw new \RuntimeException('Failed to bootstrap test admin.');
            }
            $this->admin = $admin;
        } else {
            $this->admin = [];
        }
    }

    public function cleanup(): void
    {
        self::removeDir($this->runtime);
    }

    public static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path) && !is_link($path)) {
                self::removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}

final class Assert
{
    public static int $assertions = 0;

    public static function same(mixed $expected, mixed $actual, string $message = ''): void
    {
        ++self::$assertions;
        if ($expected !== $actual) {
            throw new \AssertionError(
                ($message !== '' ? $message . ': ' : '')
                . 'Expected ' . var_export($expected, true)
                . ', got ' . var_export($actual, true)
            );
        }
    }

    public static function true(bool $condition, string $message = ''): void
    {
        ++self::$assertions;
        if (!$condition) {
            throw new \AssertionError($message !== '' ? $message : 'Expected true, got false.');
        }
    }

    public static function false(bool $condition, string $message = ''): void
    {
        ++self::$assertions;
        if ($condition) {
            throw new \AssertionError($message !== '' ? $message : 'Expected false, got true.');
        }
    }

    public static function contains(string $needle, string $haystack, string $message = ''): void
    {
        ++self::$assertions;
        if (!str_contains($haystack, $needle)) {
            throw new \AssertionError(
                ($message !== '' ? $message . ': ' : '')
                . "Expected string to contain '{$needle}', got: " . substr($haystack, 0, 300)
            );
        }
    }

    public static function notContains(string $needle, string $haystack, string $message = ''): void
    {
        ++self::$assertions;
        if (str_contains($haystack, $needle)) {
            throw new \AssertionError(
                ($message !== '' ? $message . ': ' : '')
                . "Expected string NOT to contain '{$needle}'."
            );
        }
    }

    public static function problem(callable $fn, ?int $expectedStatus = null, ?string $expectedMessagePart = null, string $label = ''): Problem
    {
        ++self::$assertions;
        try {
            $fn();
        } catch (Problem $e) {
            if ($expectedStatus !== null && $e->status !== $expectedStatus) {
                throw new \AssertionError(
                    ($label !== '' ? $label . ': ' : '')
                    . "Expected Problem status {$expectedStatus}, got {$e->status} ({$e->getMessage()})."
                );
            }
            if ($expectedMessagePart !== null && !str_contains($e->getMessage(), $expectedMessagePart)) {
                throw new \AssertionError(
                    ($label !== '' ? $label . ': ' : '')
                    . "Expected Problem message to contain '{$expectedMessagePart}', got '{$e->getMessage()}'."
                );
            }
            return $e;
        }
        throw new \AssertionError(
            ($label !== '' ? $label . ': ' : '')
            . 'Expected STS\\Domain\\Problem to be thrown, but none was thrown.'
        );
    }

    public static function throws(string $exceptionClass, callable $fn, string $label = ''): \Throwable
    {
        ++self::$assertions;
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!$e instanceof $exceptionClass) {
                throw new \AssertionError(
                    ($label !== '' ? $label . ': ' : '')
                    . "Expected {$exceptionClass}, got " . get_class($e) . " ({$e->getMessage()})."
                );
            }
            return $e;
        }
        throw new \AssertionError(
            ($label !== '' ? $label . ': ' : '')
            . "Expected {$exceptionClass} to be thrown, but none was thrown."
        );
    }
}

final class SuiteRunner
{
    /** @var array<int, array{name: string, fn: callable}> */
    private array $cases = [];

    public function __construct(private string $suiteName) {}

    public function add(string $name, callable $fn): void
    {
        $this->cases[] = ['name' => $name, 'fn' => $fn];
    }

    /** @return array{suite: string, passed: int, failed: int, assertions: int} */
    public function run(): array
    {
        $passed = 0;
        $failed = 0;
        $beforeAssertions = Assert::$assertions;

        echo "=== Suite: {$this->suiteName} ===\n";
        foreach ($this->cases as $case) {
            try {
                ($case['fn'])();
                ++$passed;
                echo "  [PASS] {$case['name']}\n";
            } catch (\Throwable $e) {
                ++$failed;
                echo "  [FAIL] {$case['name']}: " . $e->getMessage() . "\n";
            }
        }

        $usedAssertions = Assert::$assertions - $beforeAssertions;
        echo sprintf("  -> %d passed, %d failed (%d assertions)\n", $passed, $failed, $usedAssertions);

        return [
            'suite' => $this->suiteName,
            'passed' => $passed,
            'failed' => $failed,
            'assertions' => $usedAssertions,
        ];
    }
}
