<?php

namespace EntitiesMemo\Tests\Unit;

use EntitiesMemo\Tests\TestCase;
use EntitiesMemo\Support\MemoType;

class MemoTypeTest extends TestCase
{
    /** @test */
    public function it_validates_string_type()
    {
        $type = MemoType::STRING;

        $this->assertTrue($type->validate('hello'));
        $this->assertTrue($type->validate('123'));
        $this->assertFalse($type->validate(['array']));
    }

    /** @test */
    public function it_validates_integer_type()
    {
        $type = MemoType::INTEGER;

        $this->assertTrue($type->validate(42));
        $this->assertTrue($type->validate('123'));
        $this->assertFalse($type->validate('abc'));
        $this->assertFalse($type->validate(3.14));
    }

    /** @test */
    public function it_validates_boolean_type()
    {
        $type = MemoType::BOOLEAN;

        $this->assertTrue($type->validate(true));
        $this->assertTrue($type->validate(false));
        $this->assertTrue($type->validate(1));
        $this->assertTrue($type->validate(0));
        $this->assertTrue($type->validate('true'));
        $this->assertTrue($type->validate('false'));
    }

    /** @test */
    public function it_validates_array_type()
    {
        $type = MemoType::ARRAY;

        $this->assertTrue($type->validate([1, 2, 3]));
        $this->assertTrue($type->validate(['key' => 'value']));
        $this->assertTrue($type->validate('{"key":"value"}'));
    }

    /** @test */
    public function it_casts_string_values()
    {
        $type = MemoType::STRING;

        $this->assertSame('hello', $type->cast('hello'));
        $this->assertSame('123', $type->cast(123));
    }

    /** @test */
    public function it_casts_integer_values()
    {
        $type = MemoType::INTEGER;

        $this->assertSame(42, $type->cast('42'));
        $this->assertSame(123, $type->cast(123));
    }

    /** @test */
    public function it_casts_float_values()
    {
        $type = MemoType::FLOAT;

        $this->assertSame(3.14, $type->cast('3.14'));
        $this->assertSame(42.0, $type->cast(42));
    }

    /** @test */
    public function it_casts_boolean_values()
    {
        $type = MemoType::BOOLEAN;

        $this->assertTrue($type->cast(true));
        $this->assertTrue($type->cast(1));
        $this->assertTrue($type->cast('true'));
        $this->assertTrue($type->cast('yes'));

        $this->assertFalse($type->cast(false));
        $this->assertFalse($type->cast(0));
        $this->assertFalse($type->cast('false'));
    }

    /** @test */
    public function it_casts_array_values()
    {
        $type = MemoType::ARRAY;

        $array = ['key' => 'value'];
        $this->assertEquals($array, $type->cast($array));

        $json = '{"key":"value"}';
        $this->assertEquals($array, $type->cast($json));
    }

    /** @test */
    public function it_returns_null_for_null_values()
    {
        $this->assertNull(MemoType::STRING->cast(null));
        $this->assertNull(MemoType::INTEGER->cast(null));
        $this->assertNull(MemoType::BOOLEAN->cast(null));
    }

    /** @test */
    public function it_returns_all_available_types()
    {
        $types = MemoType::all();

        $this->assertIsArray($types);
        $this->assertContains('string', $types);
        $this->assertContains('integer', $types);
        $this->assertContains('boolean', $types);
        $this->assertContains('array', $types);
    }
}
