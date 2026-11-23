<?php
declare(strict_types=1);

final class MutableClock implements STS\Shared\Clock
{
    public function __construct(public int $timestamp) {}
    public function now(): int { return $this->timestamp; }
}
