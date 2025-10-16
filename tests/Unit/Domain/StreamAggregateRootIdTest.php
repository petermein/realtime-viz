<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Stream\StreamAggregateRootId;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

class StreamAggregateRootIdTest extends TestCase
{
    public function test_can_create_from_string(): void
    {
        $id = '550e8400-e29b-41d4-a716-446655440000';
        $streamId = StreamAggregateRootId::fromString($id);

        $this->assertEquals($id, $streamId->toString());
    }

    public function test_can_create_from_uuid(): void
    {
        $uuid = Uuid::uuid7();
        $streamId = StreamAggregateRootId::fromUuid($uuid);

        $this->assertEquals($uuid->toString(), $streamId->toString());
    }

    public function test_can_generate_new_id(): void
    {
        $streamId = StreamAggregateRootId::generate();

        $this->assertInstanceOf(StreamAggregateRootId::class, $streamId);
        $this->assertNotEmpty($streamId->toString());
        $this->assertTrue(Uuid::isValid($streamId->toString()));
    }

    public function test_can_convert_to_uuid(): void
    {
        $uuid = Uuid::uuid7();
        $streamId = StreamAggregateRootId::fromUuid($uuid);

        $this->assertEquals($uuid, $streamId->toUuid());
    }

    public function test_equals_compares_correctly(): void
    {
        $id = '550e8400-e29b-41d4-a716-446655440000';
        $streamId1 = StreamAggregateRootId::fromString($id);
        $streamId2 = StreamAggregateRootId::fromString($id);
        $streamId3 = StreamAggregateRootId::generate();

        $this->assertTrue($streamId1->equals($streamId2));
        $this->assertFalse($streamId1->equals($streamId3));
    }

    public function test_can_be_cast_to_string(): void
    {
        $id = '550e8400-e29b-41d4-a716-446655440000';
        $streamId = StreamAggregateRootId::fromString($id);

        $this->assertEquals($id, (string) $streamId);
    }

    public function test_implements_aggregate_root_id_interface(): void
    {
        $streamId = StreamAggregateRootId::generate();

        $this->assertInstanceOf(\EventSauce\EventSourcing\AggregateRootId::class, $streamId);
    }
}
