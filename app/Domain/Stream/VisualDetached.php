<?php

declare(strict_types=1);

namespace App\Domain\Stream;

final readonly class VisualDetached
{
    public function __construct(
        public string $streamId,
        public string $visualId,
    ) {}
}
