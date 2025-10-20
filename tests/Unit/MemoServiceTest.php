<?php

namespace EntitiesMemo\Tests\Unit;

use EntitiesMemo\Tests\TestCase;
use EntitiesMemo\Tests\Models\TestModel;
use EntitiesMemo\Services\MemoService;
use EntitiesMemo\Support\MemoType;
use EntitiesMemo\Exceptions\InvalidMemoTypeException;

class MemoServiceTest extends TestCase
{
    protected MemoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MemoService::class);
    }

    /** @test */
    public function it_creates_memo_with_type_validation()
    {
        $model = TestModel::create(['name' => 'Test']);

        $memo = $this->service->createMemo(
            $model,
            'age',
            25,
            MemoType::INTEGER
        );

        $this->assertEquals('age', $memo->key);
        $this->assertEquals(25, $memo->casted_value);
        $this->assertEquals(MemoType::INTEGER, $memo->type);
    }

    /** @test */
    public function it_throws_exception_for_invalid_type()
    {
        $this->expectException(InvalidMemoTypeException::class);

        $model = TestModel::create(['name' => 'Test']);

        $this->service->createMemo(
            $model,
            'age',
            'not-a-number',
            MemoType::INTEGER
        );
    }

    /** @test */
    public function it_creates_many_memos_in_transaction()
    {
        $model = TestModel::create(['name' => 'Test']);

        $this->service->createManyMemos($model, [
            'key1' => ['value' => 'value1', 'type' => MemoType::STRING],
            'key2' => ['value' => 42, 'type' => MemoType::INTEGER],
            'key3' => ['value' => true, 'type' => MemoType::BOOLEAN],
        ]);

        $this->assertEquals(3, $model->memos()->count());
        $this->assertEquals('value1', $model->getMemo('key1'));
        $this->assertEquals(42, $model->getMemo('key2'));
        $this->assertTrue($model->getMemo('key3'));
    }

    /** @test */
    public function it_converts_memo_type()
    {
        $model = TestModel::create(['name' => 'Test']);

        $memo = $this->service->createMemo(
            $model,
            'score',
            '42',
            MemoType::STRING
        );

        $this->assertEquals(MemoType::STRING, $memo->type);
        $this->assertIsString($memo->casted_value);

        $converted = $this->service->convertMemoType($memo, MemoType::INTEGER);

        $this->assertEquals(MemoType::INTEGER, $converted->type);
        $this->assertIsInt($converted->casted_value);
        $this->assertEquals(42, $converted->casted_value);
    }

    /** @test */
    public function it_searches_memos_across_entities()
    {
        $model1 = TestModel::create(['name' => 'Model1']);
        $model1->setMemo('bio', 'Laravel developer');

        $model2 = TestModel::create(['name' => 'Model2']);
        $model2->setMemo('bio', 'PHP developer');

        $results = $this->service->searchMemos('developer');

        $this->assertCount(2, $results);
    }

    /** @test */
    public function it_gets_statistics()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('str', 'string', MemoType::STRING);
        $model->setMemo('int', 42, MemoType::INTEGER);
        $model->setMemo('bool', true, MemoType::BOOLEAN);

        $stats = $this->service->getStatistics($model);

        $this->assertEquals(3, $stats['total']);
        $this->assertArrayHasKey('by_type', $stats);
    }

    /** @test */
    public function it_duplicates_memos_between_entities()
    {
        $source = TestModel::create(['name' => 'Source']);
        $source->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $target = TestModel::create(['name' => 'Target']);

        $count = $this->service->duplicateMemos($source, $target);

        $this->assertEquals(3, $count);
        $this->assertEquals(3, $target->memos()->count());
        $this->assertEquals('value1', $target->getMemo('key1'));
    }

    /** @test */
    public function it_duplicates_specific_memos_only()
    {
        $source = TestModel::create(['name' => 'Source']);
        $source->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $target = TestModel::create(['name' => 'Target']);

        $count = $this->service->duplicateMemos($source, $target, ['key1', 'key3']);

        $this->assertEquals(2, $count);
        $this->assertEquals(2, $target->memos()->count());
        $this->assertTrue($target->hasMemo('key1'));
        $this->assertFalse($target->hasMemo('key2'));
        $this->assertTrue($target->hasMemo('key3'));
    }

    /** @test */
    public function it_merges_memos_from_multiple_sources()
    {
        $source1 = TestModel::create(['name' => 'Source1']);
        $source1->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
        ]);

        $source2 = TestModel::create(['name' => 'Source2']);
        $source2->setMemos([
            'key3' => 'value3',
            'key4' => 'value4',
        ]);

        $target = TestModel::create(['name' => 'Target']);

        $this->service->mergeMemos($target, [$source1, $source2]);

        $this->assertEquals(4, $target->memos()->count());
        $this->assertEquals('value1', $target->getMemo('key1'));
        $this->assertEquals('value4', $target->getMemo('key4'));
    }

    /** @test */
    public function it_respects_overwrite_flag_when_merging()
    {
        $source1 = TestModel::create(['name' => 'Source1']);
        $source1->setMemo('shared', 'original');

        $source2 = TestModel::create(['name' => 'Source2']);
        $source2->setMemo('shared', 'updated');

        $target = TestModel::create(['name' => 'Target']);
        $target->setMemo('shared', 'target-value');

        // Without overwrite
        $this->service->mergeMemos($target, [$source1, $source2], false);
        $this->assertEquals('target-value', $target->fresh()->getMemo('shared'));

        // With overwrite
        $this->service->mergeMemos($target, [$source1, $source2], true);
        $this->assertEquals('updated', $target->fresh()->getMemo('shared'));
    }
}
