<?php

declare(strict_types=1);

namespace App\Domain\Stream;

use EventSauce\EventSourcing\AggregateRootId;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

final readonly class StreamAggregateRootId implements AggregateRootId
{
    private string $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public static function fromString(string $id): static
    {
        return new self($id);
    }

    public static function fromUuid(UuidInterface $uuid): self
    {
        return new self($uuid->toString());
    }

    public static function generate(): self
    {
        return new self(Uuid::uuid7()->toString());
    }

    public function toString(): string
    {
        return $this->id;
    }

    public function toUuid(): UuidInterface
    {
        return Uuid::fromString($this->id);
    }

    public function equals(AggregateRootId $other): bool
    {
        return $this->toString() === $other->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
