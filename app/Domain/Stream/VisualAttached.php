<?php

declare(strict_types=1);

namespace App\Domain\Stream;

final readonly class VisualAttached
{
    public function __construct(
        public string $streamId,
        public string $visualId,
        public string $visualType,
        public array $config,
    ) {}
}
