<?php
declare(strict_types=1);

namespace STS\Domain;

final class Problem extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly ?int $retryAt = null,
    ) {
        parent::__construct($message);
    }
}
