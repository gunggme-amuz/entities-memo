<?php

namespace EntitiesMemo\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use EntitiesMemo\Models\EntityMemo;
use EntitiesMemo\Support\MemoType;
use EntitiesMemo\Support\MemoCollection;
use Illuminate\Support\Facades\DB;

trait HasMemos
{
    /**
     * Polymorphic relationship to memos.
     */
    public function memos(): MorphMany
    {
        return $this->morphMany(EntityMemo::class, 'memoable')
                    ->orderBy('sort_order');
    }

    /**
     * Boot the trait.
     */
    public static function bootHasMemos(): void
    {
        // Optionally eager load memos when model is retrieved
        if (config('entities-memo.eager_load', false)) {
            static::retrieved(function ($model) {
                if (!$model->relationLoaded('memos')) {
                    $model->load('memos');
                }
            });
        }
    }

    /**
     * Set a memo value.
     */
    public function setMemo(
        string $key,
        mixed $value,
        MemoType $type = MemoType::STRING,
        array $meta = []
    ): EntityMemo {
        return $this->memos()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'meta' => $meta,
            ]
        );
    }

    /**
     * Get a memo value.
     */
    public function getMemo(string $key, mixed $default = null): mixed
    {
        if ($this->relationLoaded('memos')) {
            $memo = $this->memos->firstWhere('key', $key);
            return $memo ? $memo->casted_value : $default;
        }

        $memo = $this->memos()->where('key', $key)->first();
        return $memo ? $memo->casted_value : $default;
    }

    /**
     * Check if a memo exists.
     */
    public function hasMemo(string $key): bool
    {
        if ($this->relationLoaded('memos')) {
            return $this->memos->contains('key', $key);
        }

        return $this->memos()->where('key', $key)->exists();
    }

    /**
     * Delete a memo.
     */
    public function deleteMemo(string $key): bool
    {
        return $this->memos()->where('key', $key)->delete() > 0;
    }

    /**
     * Get multiple memos.
     */
    public function getMemos(array $keys = []): MemoCollection
    {
        if ($this->relationLoaded('memos') && empty($keys)) {
            return new MemoCollection($this->memos);
        }

        $query = $this->memos();

        if (!empty($keys)) {
            $query->whereIn('key', $keys);
        }

        return new MemoCollection($query->get());
    }

    /**
     * Get all memos as key-value array.
     */
    public function getMemosArray(array $keys = []): array
    {
        return $this->getMemos($keys)->toKeyValue();
    }

    /**
     * Set multiple memos at once.
     */
    public function setMemos(array $memos): void
    {
        foreach ($memos as $key => $data) {
            if (is_array($data) && isset($data['value'])) {
                $this->setMemo(
                    $key,
                    $data['value'],
                    $data['type'] ?? MemoType::STRING,
                    $data['meta'] ?? []
                );
            } else {
                $this->setMemo($key, $data);
            }
        }
    }

    /**
     * Sync memos (delete others, update existing).
     */
    public function syncMemos(array $memos): void
    {
        DB::transaction(function () use ($memos) {
            $keys = array_keys($memos);

            // Delete memos not in the provided keys
            $this->memos()->whereNotIn('key', $keys)->delete();

            // Set all provided memos
            $this->setMemos($memos);
        });
    }

    /**
     * Delete all memos.
     */
    public function clearMemos(): bool
    {
        return $this->memos()->delete() > 0;
    }

    /**
     * Magic getter for memo_ prefixed properties.
     */
    public function __get($key)
    {
        // Check if it's a memo_ prefixed key
        if (str_starts_with($key, 'memo_')) {
            $memoKey = substr($key, 5);
            return $this->getMemo($memoKey);
        }

        // Fall back to default behavior
        return parent::__get($key);
    }

    /**
     * Magic setter for memo_ prefixed properties.
     */
    public function __set($key, $value)
    {
        if (str_starts_with($key, 'memo_')) {
            $memoKey = substr($key, 5);
            $this->setMemo($memoKey, $value);
            return;
        }

        parent::__set($key, $value);
    }

    /**
     * Magic isset for memo_ prefixed properties.
     */
    public function __isset($key)
    {
        if (str_starts_with($key, 'memo_')) {
            $memoKey = substr($key, 5);
            return $this->hasMemo($memoKey);
        }

        return parent::__isset($key);
    }

    /**
     * Magic unset for memo_ prefixed properties.
     */
    public function __unset($key)
    {
        if (str_starts_with($key, 'memo_')) {
            $memoKey = substr($key, 5);
            $this->deleteMemo($memoKey);
            return;
        }

        parent::__unset($key);
    }

    /**
     * Scope: Filter models by memo value.
     */
    public function scopeWhereMemo($query, string $key, mixed $value)
    {
        return $query->whereHas('memos', function ($q) use ($key, $value) {
            $searchValue = strtolower((string) $value);
            $q->where('key', $key)
              ->where('searchable_value', $searchValue);
        });
    }

    /**
     * Scope: Filter models by memo value (LIKE).
     */
    public function scopeWhereMemoLike($query, string $key, string $pattern)
    {
        return $query->whereHas('memos', function ($q) use ($key, $pattern) {
            $q->where('key', $key)
              ->where('searchable_value', 'like', strtolower($pattern));
        });
    }

    /**
     * Scope: Filter models by memo value (IN).
     */
    public function scopeWhereMemoIn($query, string $key, array $values)
    {
        $searchable = array_map(fn($v) => strtolower((string) $v), $values);

        return $query->whereHas('memos', function ($q) use ($key, $searchable) {
            $q->where('key', $key)
              ->whereIn('searchable_value', $searchable);
        });
    }

    /**
     * Scope: Filter models that have a specific memo.
     */
    public function scopeHasMemoKey($query, string $key)
    {
        return $query->whereHas('memos', function ($q) use ($key) {
            $q->where('key', $key);
        });
    }

    /**
     * Scope: Filter models by memo type.
     */
    public function scopeWhereMemoType($query, string $key, MemoType $type)
    {
        return $query->whereHas('memos', function ($q) use ($key, $type) {
            $q->where('key', $key)
              ->where('type', $type->value);
        });
    }
}
