<?php

declare(strict_types=1);

namespace App\Domain\Stream;

final readonly class DataPointReceived
{
    public function __construct(
        public string $streamId,
        public array $data,
        public array $capabilities,
        public array $metadata,
        public \DateTimeImmutable $timestamp,
    ) {}
}
