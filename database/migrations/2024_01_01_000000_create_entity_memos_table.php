<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = config('entities-memo.table_name', 'entity_memos');

        Schema::create($tableName, function (Blueprint $table) {
            $table->id();

            // Polymorphic relationship columns
            $table->morphs('memoable');

            // Memo data columns
            $table->string('key')->index();
            $table->string('type', 20)->default('string');
            $table->text('value')->nullable();
            $table->json('meta')->nullable();

            // Searchable value for performance
            $table->string('searchable_value')->nullable()->index();

            // Sorting and priority
            $table->integer('sort_order')->default(0)->index();

            // Access control
            $table->boolean('is_public')->default(true);
            $table->json('permissions')->nullable();

            $table->timestamps();

            // Soft deletes (optional)
            if (config('entities-memo.soft_deletes', true)) {
                $table->softDeletes();
            }

            // Composite unique index: one key per entity
            $table->unique(['memoable_id', 'memoable_type', 'key'], 'unique_entity_memo_key');

            // Additional indexes for performance
            $table->index(['memoable_id', 'memoable_type', 'type'], 'idx_memoable_type');
            $table->index(['key', 'searchable_value'], 'idx_key_search');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = config('entities-memo.table_name', 'entity_memos');
        Schema::dropIfExists($tableName);
    }
};
