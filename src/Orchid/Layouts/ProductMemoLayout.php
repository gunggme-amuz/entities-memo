<?php

namespace EntitiesMemo\Orchid\Layouts;

use EntitiesMemo\Orchid\MemoLayout;
use EntitiesMemo\Support\MemoType;

/**
 * 제품 메모 레이아웃 예제
 *
 * MemoLayout을 상속하여 간단하게 메모 필드를 정의할 수 있습니다.
 */
class ProductMemoLayout extends MemoLayout
{
    /**
     * 메모 필드 정의
     */
    protected function memoFields(): array
    {
        return [
            [
                'key' => 'brand',
                'title' => '브랜드',
                'type' => MemoType::STRING,
                'options' => [
                    'placeholder' => '브랜드명을 입력하세요',
                ],
            ],
            [
                'key' => 'color',
                'title' => '색상',
                'type' => MemoType::STRING,
            ],
            [
                'key' => 'weight',
                'title' => '무게 (g)',
                'type' => MemoType::INTEGER,
                'options' => [
                    'min' => 0,
                ],
            ],
            [
                'key' => 'stock_quantity',
                'title' => '재고 수량',
                'type' => MemoType::INTEGER,
                'options' => [
                    'min' => 0,
                    'required' => true,
                ],
            ],
            [
                'key' => 'featured',
                'title' => '추천 상품',
                'type' => MemoType::BOOLEAN,
            ],
            [
                'key' => 'specifications',
                'title' => '상세 스펙',
                'type' => MemoType::TEXT,
                'options' => [
                    'rows' => 5,
                ],
            ],
        ];
    }
}
