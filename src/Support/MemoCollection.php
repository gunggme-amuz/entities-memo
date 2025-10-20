<?php

namespace EntitiesMemo\Support;

use Illuminate\Database\Eloquent\Collection;

class MemoCollection extends Collection
{
    /**
     * Convert memos to a key-value array.
     */
    public function toKeyValue(): array
    {
        return $this->pluck('casted_value', 'key')->toArray();
    }

    /**
     * Group memos by type.
     */
    public function groupByType(): Collection
    {
        return $this->groupBy(fn($memo) => $memo->type->value);
    }

    /**
     * Filter to only public memos.
     */
    public function onlyPublic(): self
    {
        return $this->filter(fn($memo) => $memo->is_public);
    }

    /**
     * Filter memos by specific type.
     */
    public function ofType(MemoType $type): self
    {
        return $this->filter(fn($memo) => $memo->type === $type);
    }

    /**
     * Search memos by value.
     */
    public function searchByValue(string $query): self
    {
        $query = strtolower($query);

        return $this->filter(function ($memo) use ($query) {
            return str_contains($memo->searchable_value ?? '', $query);
        });
    }

    /**
     * Get memos by keys.
     */
    public function byKeys(array $keys): self
    {
        return $this->filter(fn($memo) => in_array($memo->key, $keys));
    }

    /**
     * Sort memos by their sort_order.
     */
    public function sorted(): self
    {
        return $this->sortBy('sort_order');
    }

    /**
     * Get only keys.
     */
    public function keys(): array
    {
        return $this->pluck('key')->toArray();
    }

    /**
     * Get only values (casted).
     */
    public function values(): array
    {
        return $this->pluck('casted_value')->toArray();
    }
}
