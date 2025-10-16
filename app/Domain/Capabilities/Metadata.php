<?php

declare(strict_types=1);

namespace App\Domain\Capabilities;

final readonly class Metadata
{
    public function __construct(
        public array $data = [],
    ) {}

    public function toArray(): array
    {
        return $this->data;
    }

    public static function fromArray(array $data): self
    {
        return new self(data: $data);
    }
}

