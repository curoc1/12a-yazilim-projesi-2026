<?php
declare(strict_types=1);

final class TestSuite
{
    public int $passed = 0;
    public int $failed = 0;

    public function test(string $name, callable $test): void
    {
        try {
            $test();
            ++$this->passed;
            echo "PASS {$name}\n";
        } catch (Throwable $e) {
            ++$this->failed;
            echo "FAIL {$name}: ".get_class($e)." — ".$e->getMessage()."\n";
        }
    }

    public function same(mixed $expected, mixed $actual): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException('Expected '.json_encode($expected).' but received '.json_encode($actual));
        }
    }

    public function true(bool $condition, string $message = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function problem(callable $action, int $status): void
    {
        try { $action(); } catch (STS\Domain\Problem $e) {
            $this->same($status, $e->status);
            return;
        }
        throw new RuntimeException('Expected domain problem '.$status);
    }
}
