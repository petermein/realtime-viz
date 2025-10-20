<?php

namespace App\Http\Controllers\Api;

use EventSauce\EventSourcing\AggregateRootId;

class StreamAggregateRootId implements AggregateRootId
{
    public function __construct(private string $id) {}

    public function toString(): string
    {
        return $this->id;
    }

    public function equals(AggregateRootId $other): bool
    {
        return $this->toString() === $other->toString();
    }

    public static function fromString(string $aggregateRootId): static
    {
        return new self($aggregateRootId);
    }
}
