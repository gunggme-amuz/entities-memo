<?php

namespace EntitiesMemo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use EntitiesMemo\Support\MemoType;

class EntityMemo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'key',
        'value',
        'type',
        'meta',
        'searchable_value',
        'sort_order',
        'is_public',
        'permissions',
    ];

    protected $casts = [
        'meta' => 'array',
        'permissions' => 'array',
        'is_public' => 'boolean',
        'sort_order' => 'integer',
        'type' => MemoType::class,
    ];

    protected $attributes = [
        'type' => 'string',
        'is_public' => true,
        'sort_order' => 0,
    ];

    /**
     * Get the table name from config.
     */
    public function getTable()
    {
        return config('entities-memo.table_name', 'entity_memos');
    }

    /**
     * Polymorphic relationship to the parent model.
     */
    public function memoable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the value casted to the appropriate type.
     */
    public function getCastedValueAttribute(): mixed
    {
        return $this->type->cast($this->value);
    }

    /**
     * Set the value and generate searchable value.
     */
    public function setValueAttribute(mixed $value): void
    {
        $this->attributes['value'] = is_array($value)
            ? json_encode($value)
            : $value;

        $this->attributes['searchable_value'] = $this->makeSearchable($value);
    }

    /**
     * Generate a searchable version of the value.
     */
    protected function makeSearchable(mixed $value): ?string
    {
        if (is_null($value)) {
            return null;
        }

        if (is_array($value)) {
            return strtolower(json_encode($value));
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $searchable = strtolower((string) $value);

        // Limit length for database column
        $maxLength = config('entities-memo.searchable.max_length', 255);

        return mb_substr($searchable, 0, $maxLength);
    }

    /**
     * Scope: Get memos for a specific entity.
     */
    public function scopeForEntity($query, Model $entity)
    {
        return $query->where('memoable_type', $entity->getMorphClass())
                     ->where('memoable_id', $entity->getKey());
    }

    /**
     * Scope: Filter by type.
     */
    public function scopeOfType($query, MemoType $type)
    {
        return $query->where('type', $type->value);
    }

    /**
     * Scope: Get only public memos.
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope: Search by key.
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    /**
     * Scope: Search by keys.
     */
    public function scopeByKeys($query, array $keys)
    {
        return $query->whereIn('key', $keys);
    }

    /**
     * Scope: Search in values.
     */
    public function scopeSearchValue($query, string $search)
    {
        $search = strtolower($search);
        return $query->where('searchable_value', 'like', "%{$search}%");
    }
}
