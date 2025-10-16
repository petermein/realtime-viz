<?php

declare(strict_types=1);

namespace App\Domain\Capabilities;

final readonly class Amount
{
    public function __construct(
        public float $value,
        public ?string $currency = null,
    ) {}

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'currency' => $this->currency,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            value: $data['value'],
            currency: $data['currency'] ?? null,
        );
    }
}

