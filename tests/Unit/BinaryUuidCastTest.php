<?php

namespace Tests\Unit;

use App\Models\Casts\BinaryUuidCast;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

class BinaryUuidCastTest extends TestCase
{
    private BinaryUuidCast $cast;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cast = new BinaryUuidCast;
    }

    public function test_can_cast_uuid_string_to_binary(): void
    {
        $uuidString = '01234567-89ab-cdef-0123-456789abcdef';
        $uuid = Uuid::fromString($uuidString);

        $binary = $this->cast->set(new \stdClass, 'id', $uuidString, []);

        $this->assertIsString($binary);
        $this->assertEquals(16, strlen($binary));
        $this->assertEquals($uuid->getBytes(), $binary);
    }

    public function test_can_cast_uuid_interface_to_binary(): void
    {
        $uuid = Uuid::uuid7();

        $binary = $this->cast->set(new \stdClass, 'id', $uuid, []);

        $this->assertIsString($binary);
        $this->assertEquals(16, strlen($binary));
        $this->assertEquals($uuid->getBytes(), $binary);
    }

    public function test_can_cast_binary_to_uuid_interface(): void
    {
        $uuid = Uuid::uuid7();
        $binary = $uuid->getBytes();

        $result = $this->cast->get(new \stdClass, 'id', $binary, []);

        $this->assertInstanceOf(\Ramsey\Uuid\UuidInterface::class, $result);
        $this->assertEquals($uuid->toString(), $result->toString());
    }

    public function test_handles_null_values(): void
    {
        $this->assertNull($this->cast->set(new \stdClass, 'id', null, []));
        $this->assertNull($this->cast->get(new \stdClass, 'id', null, []));
    }

    public function test_throws_exception_for_invalid_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cast->set(new \stdClass, 'id', 'invalid-uuid', []);
    }
}
