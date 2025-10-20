<?php

namespace EntitiesMemo\Orchid\Concerns;

use EntitiesMemo\Support\MemoType;

/**
 * Orchid Screen에서 메모 저장을 쉽게 할 수 있도록 하는 Trait
 */
trait SavesMemos
{
    /**
     * 메모 타입 매핑 (서브클래스에서 오버라이드 가능)
     */
    protected function memoTypeMap(): array
    {
        return [
            // 정수형
            'weight' => MemoType::INTEGER,
            'stock_quantity' => MemoType::INTEGER,
            'reorder_level' => MemoType::INTEGER,
            'shipping_weight' => MemoType::INTEGER,
            'delivery_days' => MemoType::INTEGER,
            'views_count' => MemoType::INTEGER,
            'birth_year' => MemoType::INTEGER,
            'age' => MemoType::INTEGER,

            // 실수형
            'discount_rate' => MemoType::FLOAT,
            'rating' => MemoType::FLOAT,
            'price_multiplier' => MemoType::FLOAT,

            // 불린형
            'featured' => MemoType::BOOLEAN,
            'new_arrival' => MemoType::BOOLEAN,
            'on_sale' => MemoType::BOOLEAN,
            'free_shipping' => MemoType::BOOLEAN,
            'verified' => MemoType::BOOLEAN,
            'active' => MemoType::BOOLEAN,
            'published' => MemoType::BOOLEAN,

            // 텍스트형
            'meta_description' => MemoType::TEXT,
            'bio' => MemoType::TEXT,
            'description' => MemoType::TEXT,
            'content' => MemoType::TEXT,
            'specifications' => MemoType::TEXT,

            // 배열/JSON
            'tags' => MemoType::ARRAY,
            'categories' => MemoType::ARRAY,
            'meta_keywords' => MemoType::ARRAY,
            'settings' => MemoType::JSON,
            'preferences' => MemoType::JSON,
            'options' => MemoType::JSON,

            // 날짜
            'expiry_date' => MemoType::DATE,
            'release_date' => MemoType::DATE,

            // 날짜시간
            'last_login' => MemoType::DATETIME,
            'processed_at' => MemoType::DATETIME,
        ];
    }

    /**
     * 메모 저장
     */
    protected function saveMemos($entity, array $memos): void
    {
        $typeMap = $this->memoTypeMap();

        foreach ($memos as $key => $value) {
            // null이나 빈 문자열은 스킵
            if (is_null($value) || $value === '') {
                continue;
            }

            // 타입 결정
            $type = $typeMap[$key] ?? $this->inferMemoType($value);

            // 메모 저장
            $entity->setMemo($key, $value, $type);
        }
    }

    /**
     * 값에서 타입 추론
     */
    protected function inferMemoType($value): MemoType
    {
        return match (true) {
            is_bool($value) => MemoType::BOOLEAN,
            is_int($value) => MemoType::INTEGER,
            is_float($value) => MemoType::FLOAT,
            is_array($value) => MemoType::ARRAY,
            default => MemoType::STRING,
        };
    }

    /**
     * 메모 검증 규칙 생성
     */
    protected function memoValidationRules(): array
    {
        return [
            'memos.stock_quantity' => 'nullable|integer|min:0',
            'memos.weight' => 'nullable|integer|min:0',
            'memos.discount_rate' => 'nullable|numeric|min:0|max:100',
            'memos.rating' => 'nullable|numeric|min:0|max:5',
        ];
    }
}
