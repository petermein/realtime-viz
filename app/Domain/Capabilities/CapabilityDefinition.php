<?php

declare(strict_types=1);

namespace App\Domain\Capabilities;

final readonly class CapabilityDefinition
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $required,
        public ?array $validation = null,
    ) {}

    public static function location(string $name, bool $required = true): self
    {
        return new self(
            name: $name,
            type: 'location',
            required: $required,
            validation: [
                'lat' => 'required|numeric|between:-90,90',
                'lng' => 'required|numeric|between:-180,180',
                'label' => 'nullable|string|max:255',
            ],
        );
    }

    public static function amount(string $name, bool $required = true): self
    {
        return new self(
            name: $name,
            type: 'amount',
            required: $required,
            validation: [
                'value' => 'required|numeric',
                'currency' => 'nullable|string|size:3',
            ],
        );
    }

    public static function metric(string $name, bool $required = true): self
    {
        return new self(
            name: $name,
            type: 'metric',
            required: $required,
            validation: [
                'name' => 'required|string|max:255',
                'value' => 'required|numeric',
                'unit' => 'nullable|string|max:50',
            ],
        );
    }

    public static function metadata(string $name, bool $required = false): self
    {
        return new self(
            name: $name,
            type: 'metadata',
            required: $required,
            validation: [
                '*' => 'nullable',
            ],
        );
    }
}

