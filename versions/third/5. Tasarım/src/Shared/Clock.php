<?php
declare(strict_types=1);

namespace STS\Shared;

interface Clock
{
    public function now(): int;
}
