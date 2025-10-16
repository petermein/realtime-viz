<?php

declare(strict_types=1);

namespace App\Domain\Capabilities;

final readonly class DestinationLocation
{
    public function __construct(
        public float $lat,
        public float $lng,
        public ?string $label = null,
    ) {}

    public function toArray(): array
    {
        return [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'label' => $this->label,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            lat: $data['lat'],
            lng: $data['lng'],
            label: $data['label'] ?? null,
        );
    }
}

