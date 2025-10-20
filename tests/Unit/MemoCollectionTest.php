<?php

namespace EntitiesMemo\Tests\Unit;

use EntitiesMemo\Tests\TestCase;
use EntitiesMemo\Tests\Models\TestModel;
use EntitiesMemo\Support\MemoType;

class MemoCollectionTest extends TestCase
{
    /** @test */
    public function it_converts_to_key_value_array()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => ['value' => 42, 'type' => MemoType::INTEGER],
            'key3' => ['value' => true, 'type' => MemoType::BOOLEAN],
        ]);

        $collection = $model->getMemos();
        $array = $collection->toKeyValue();

        $this->assertEquals('value1', $array['key1']);
        $this->assertEquals(42, $array['key2']);
        $this->assertTrue($array['key3']);
    }

    /** @test */
    public function it_groups_by_type()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('str1', 'string1', MemoType::STRING);
        $model->setMemo('str2', 'string2', MemoType::STRING);
        $model->setMemo('int1', 42, MemoType::INTEGER);
        $model->setMemo('bool1', true, MemoType::BOOLEAN);

        $collection = $model->getMemos();
        $grouped = $collection->groupByType();

        $this->assertCount(2, $grouped['string']);
        $this->assertCount(1, $grouped['integer']);
        $this->assertCount(1, $grouped['boolean']);
    }

    /** @test */
    public function it_filters_by_type()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('str', 'string', MemoType::STRING);
        $model->setMemo('int', 42, MemoType::INTEGER);
        $model->setMemo('bool', true, MemoType::BOOLEAN);

        $collection = $model->getMemos();
        $integers = $collection->ofType(MemoType::INTEGER);

        $this->assertCount(1, $integers);
        $this->assertEquals('int', $integers->first()->key);
    }

    /** @test */
    public function it_searches_by_value()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('bio', 'Laravel developer');
        $model->setMemo('skill', 'PHP programming');
        $model->setMemo('hobby', 'Reading books');

        $collection = $model->getMemos();
        $results = $collection->search('php');

        $this->assertCount(1, $results);
        $this->assertEquals('skill', $results->first()->key);
    }

    /** @test */
    public function it_gets_by_keys()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
            'key4' => 'value4',
        ]);

        $collection = $model->getMemos();
        $selected = $collection->byKeys(['key1', 'key3']);

        $this->assertCount(2, $selected);
        $this->assertTrue($selected->contains('key', 'key1'));
        $this->assertTrue($selected->contains('key', 'key3'));
    }

    /** @test */
    public function it_sorts_by_sort_order()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('third', 'value3', MemoType::STRING, ['sort_order' => 3]);
        $model->setMemo('first', 'value1', MemoType::STRING, ['sort_order' => 1]);
        $model->setMemo('second', 'value2', MemoType::STRING, ['sort_order' => 2]);

        // Reload to get actual sort_order from database
        $model = $model->fresh();

        // Update sort orders
        $model->memos()->where('key', 'first')->update(['sort_order' => 1]);
        $model->memos()->where('key', 'second')->update(['sort_order' => 2]);
        $model->memos()->where('key', 'third')->update(['sort_order' => 3]);

        $collection = $model->getMemos();
        $sorted = $collection->sorted();

        $this->assertEquals('first', $sorted->first()->key);
        $this->assertEquals('third', $sorted->last()->key);
    }

    /** @test */
    public function it_gets_only_keys()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $collection = $model->getMemos();
        $keys = $collection->keys();

        $this->assertIsArray($keys);
        $this->assertCount(3, $keys);
        $this->assertContains('key1', $keys);
        $this->assertContains('key2', $keys);
        $this->assertContains('key3', $keys);
    }

    /** @test */
    public function it_gets_only_values()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $collection = $model->getMemos();
        $values = $collection->values();

        $this->assertIsArray($values);
        $this->assertCount(3, $values);
        $this->assertContains('value1', $values);
        $this->assertContains('value2', $values);
        $this->assertContains('value3', $values);
    }
}
