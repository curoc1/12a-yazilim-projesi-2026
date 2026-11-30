<?php
declare(strict_types=1);

namespace STS\Shared;

final class SystemClock implements Clock
{
    public function now(): int
    {
        return time();
    }
}
