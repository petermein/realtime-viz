<?php

declare(strict_types=1);

namespace App\Domain\Stream;

final readonly class StreamCreated
{
    public function __construct(
        public string $streamId,
        public string $tenantId,
        public string $name,
        public array $capabilities,
    ) {}
}
