<?php

namespace App\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

class BinaryUuidCast implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  mixed  $value
     */
    public function get($model, string $key, $value, array $attributes): ?UuidInterface
    {
        if ($value === null) {
            return null;
        }

        return Uuid::fromBytes($value);
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  UuidInterface|string|null  $value
     */
    public function set($model, string $key, $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = Uuid::fromString($value);
        }

        if (! $value instanceof UuidInterface) {
            throw new \InvalidArgumentException('Value must be a UUID string or UuidInterface instance');
        }

        return $value->getBytes();
    }
}
