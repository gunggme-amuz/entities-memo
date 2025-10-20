<?php

namespace EntitiesMemo\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use EntitiesMemo\Models\EntityMemo;
use EntitiesMemo\Support\MemoType;
use EntitiesMemo\Exceptions\InvalidMemoTypeException;

class MemoService
{
    public function __construct(
        protected TypeCaster $typeCaster
    ) {}

    /**
     * Create a memo with type validation.
     */
    public function createMemo(
        Model $entity,
        string $key,
        mixed $value,
        MemoType $type = MemoType::STRING,
        array $options = []
    ): EntityMemo {
        // Validate type
        if (!$type->validate($value)) {
            throw new InvalidMemoTypeException(
                "Value does not match type: {$type->value}"
            );
        }

        // Cast value
        $castedValue = $this->typeCaster->cast($value, $type);

        // Create memo
        return $entity->memos()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $castedValue,
                'type' => $type,
                'meta' => $options['meta'] ?? [],
                'is_public' => $options['is_public'] ?? true,
                'sort_order' => $options['sort_order'] ?? 0,
                'permissions' => $options['permissions'] ?? null,
            ]
        );
    }

    /**
     * Create multiple memos in a transaction.
     */
    public function createManyMemos(Model $entity, array $memos): void
    {
        DB::transaction(function () use ($entity, $memos) {
            foreach ($memos as $key => $config) {
                $this->createMemo(
                    $entity,
                    $key,
                    $config['value'],
                    $config['type'] ?? MemoType::STRING,
                    $config
                );
            }
        });
    }

    /**
     * Convert a memo to a different type.
     */
    public function convertMemoType(EntityMemo $memo, MemoType $newType): EntityMemo
    {
        $converted = $this->typeCaster->convert(
            $memo->casted_value,
            $memo->type,
            $newType
        );

        $memo->update([
            'value' => $converted,
            'type' => $newType,
        ]);

        return $memo->fresh();
    }

    /**
     * Search memos across all entities.
     */
    public function searchMemos(
        string $query,
        array $types = [],
        ?string $memoableType = null
    ): Collection {
        return EntityMemo::query()
            ->when(!empty($types), fn($q) => $q->whereIn('type', array_map(fn($t) => $t->value, $types)))
            ->when($memoableType, fn($q) => $q->where('memoable_type', $memoableType))
            ->where('searchable_value', 'like', "%{$query}%")
            ->with('memoable')
            ->get();
    }

    /**
     * Get statistics about memos.
     */
    public function getStatistics(?Model $entity = null): array
    {
        $query = $entity ? EntityMemo::forEntity($entity) : EntityMemo::query();

        return [
            'total' => $query->count(),
            'by_type' => $query->select('type', DB::raw('count(*) as count'))
                               ->groupBy('type')
                               ->pluck('count', 'type')
                               ->toArray(),
            'public' => $query->where('is_public', true)->count(),
            'private' => $query->where('is_public', false)->count(),
        ];
    }

    /**
     * Duplicate memos from one entity to another.
     */
    public function duplicateMemos(Model $source, Model $target, array $keys = []): int
    {
        $memos = $source->getMemos($keys);

        $count = 0;
        foreach ($memos as $memo) {
            $target->setMemo(
                $memo->key,
                $memo->casted_value,
                $memo->type,
                $memo->meta
            );
            $count++;
        }

        return $count;
    }

    /**
     * Merge memos from multiple entities.
     */
    public function mergeMemos(Model $target, array $sources, bool $overwrite = true): void
    {
        DB::transaction(function () use ($target, $sources, $overwrite) {
            foreach ($sources as $source) {
                $memos = $source->getMemos();

                foreach ($memos as $memo) {
                    // Check if key exists in target
                    if (!$overwrite && $target->hasMemo($memo->key)) {
                        continue;
                    }

                    $target->setMemo(
                        $memo->key,
                        $memo->casted_value,
                        $memo->type,
                        $memo->meta
                    );
                }
            }
        });
    }
}
