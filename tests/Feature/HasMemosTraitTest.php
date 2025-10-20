<?php

namespace EntitiesMemo\Tests\Feature;

use EntitiesMemo\Tests\TestCase;
use EntitiesMemo\Tests\Models\TestModel;
use EntitiesMemo\Support\MemoType;

class HasMemosTraitTest extends TestCase
{
    /** @test */
    public function it_can_set_and_get_a_memo()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('nickname', 'CodeMaster');

        $this->assertEquals('CodeMaster', $model->getMemo('nickname'));
    }

    /** @test */
    public function it_can_set_typed_memos()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('age', 25, MemoType::INTEGER);
        $model->setMemo('score', 95.5, MemoType::FLOAT);
        $model->setMemo('active', true, MemoType::BOOLEAN);
        $model->setMemo('tags', ['php', 'laravel'], MemoType::ARRAY);

        $this->assertIsInt($model->getMemo('age'));
        $this->assertEquals(25, $model->getMemo('age'));

        $this->assertIsFloat($model->getMemo('score'));
        $this->assertEquals(95.5, $model->getMemo('score'));

        $this->assertIsBool($model->getMemo('active'));
        $this->assertTrue($model->getMemo('active'));

        $this->assertIsArray($model->getMemo('tags'));
        $this->assertEquals(['php', 'laravel'], $model->getMemo('tags'));
    }

    /** @test */
    public function it_returns_default_value_when_memo_not_found()
    {
        $model = TestModel::create(['name' => 'Test']);

        $result = $model->getMemo('nonexistent', 'default');

        $this->assertEquals('default', $result);
    }

    /** @test */
    public function it_can_check_if_memo_exists()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('test', 'value');

        $this->assertTrue($model->hasMemo('test'));
        $this->assertFalse($model->hasMemo('nonexistent'));
    }

    /** @test */
    public function it_can_delete_a_memo()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('temp', 'value');
        $this->assertTrue($model->hasMemo('temp'));

        $model->deleteMemo('temp');
        $this->assertFalse($model->hasMemo('temp'));
    }

    /** @test */
    public function it_can_set_multiple_memos_at_once()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'nickname' => 'TestUser',
            'age' => ['value' => 30, 'type' => MemoType::INTEGER],
            'bio' => ['value' => 'Developer', 'type' => MemoType::TEXT],
        ]);

        $this->assertEquals('TestUser', $model->getMemo('nickname'));
        $this->assertEquals(30, $model->getMemo('age'));
        $this->assertEquals('Developer', $model->getMemo('bio'));
    }

    /** @test */
    public function it_can_sync_memos()
    {
        $model = TestModel::create(['name' => 'Test']);

        // Create initial memos
        $model->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $this->assertEquals(3, $model->memos()->count());

        // Sync with new set (should remove key2 and key3)
        $model->syncMemos([
            'key1' => 'updated',
            'key4' => 'new',
        ]);

        $this->assertEquals(2, $model->memos()->count());
        $this->assertEquals('updated', $model->getMemo('key1'));
        $this->assertEquals('new', $model->getMemo('key4'));
        $this->assertFalse($model->hasMemo('key2'));
    }

    /** @test */
    public function it_can_use_magic_properties()
    {
        $model = TestModel::create(['name' => 'Test']);

        // Set using magic setter
        $model->memo_nickname = 'MagicNick';

        // Get using magic getter
        $this->assertEquals('MagicNick', $model->memo_nickname);

        // Check using isset
        $this->assertTrue(isset($model->memo_nickname));

        // Unset using magic unset
        unset($model->memo_nickname);
        $this->assertFalse(isset($model->memo_nickname));
    }

    /** @test */
    public function it_can_query_models_by_memo_value()
    {
        $model1 = TestModel::create(['name' => 'Model1']);
        $model1->setMemo('status', 'active');

        $model2 = TestModel::create(['name' => 'Model2']);
        $model2->setMemo('status', 'inactive');

        $model3 = TestModel::create(['name' => 'Model3']);
        $model3->setMemo('status', 'active');

        $activeModels = TestModel::whereMemo('status', 'active')->get();

        $this->assertCount(2, $activeModels);
        $this->assertTrue($activeModels->contains('id', $model1->id));
        $this->assertTrue($activeModels->contains('id', $model3->id));
    }

    /** @test */
    public function it_can_query_models_with_like()
    {
        $model1 = TestModel::create(['name' => 'Model1']);
        $model1->setMemo('bio', 'Laravel developer');

        $model2 = TestModel::create(['name' => 'Model2']);
        $model2->setMemo('bio', 'PHP developer');

        $model3 = TestModel::create(['name' => 'Model3']);
        $model3->setMemo('bio', 'JavaScript developer');

        $developers = TestModel::whereMemoLike('bio', '%developer%')->get();

        $this->assertCount(3, $developers);
    }

    /** @test */
    public function it_can_get_memos_as_key_value_array()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => ['value' => 42, 'type' => MemoType::INTEGER],
            'key3' => ['value' => true, 'type' => MemoType::BOOLEAN],
        ]);

        $array = $model->getMemosArray();

        $this->assertIsArray($array);
        $this->assertEquals('value1', $array['key1']);
        $this->assertEquals(42, $array['key2']);
        $this->assertTrue($array['key3']);
    }

    /** @test */
    public function it_can_clear_all_memos()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemos([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $this->assertEquals(3, $model->memos()->count());

        $model->clearMemos();

        $this->assertEquals(0, $model->memos()->count());
    }

    /** @test */
    public function it_updates_existing_memo_when_setting_same_key()
    {
        $model = TestModel::create(['name' => 'Test']);

        $model->setMemo('counter', 1, MemoType::INTEGER);
        $this->assertEquals(1, $model->getMemo('counter'));

        $model->setMemo('counter', 2, MemoType::INTEGER);
        $this->assertEquals(2, $model->getMemo('counter'));

        // Should only have one memo
        $this->assertEquals(1, $model->memos()->where('key', 'counter')->count());
    }
}
