<?php

namespace EntitiesMemo\Orchid;

use Orchid\Screen\Layouts\Rows;
use EntitiesMemo\Support\MemoType;

/**
 * Abstract Memo Layout for Orchid Screens
 *
 * 메모 필드를 쉽게 정의할 수 있는 추상 레이아웃 클래스
 */
abstract class MemoLayout extends Rows
{
    /**
     * 메모 필드 정의 (서브클래스에서 구현)
     *
     * @return array
     *
     * @example
     * protected function memoFields(): array
     * {
     *     return [
     *         ['key' => 'nickname', 'title' => '닉네임'],
     *         ['key' => 'age', 'title' => '나이', 'type' => MemoType::INTEGER],
     *         ['key' => 'bio', 'title' => '자기소개', 'type' => MemoType::TEXT],
     *     ];
     * }
     */
    abstract protected function memoFields(): array;

    /**
     * Orchid 필드 생성
     */
    protected function fields(): array
    {
        $definitions = $this->memoFields();
        $fields = [];

        foreach ($definitions as $definition) {
            // 배열이 아니면 스킵
            if (!is_array($definition)) {
                continue;
            }

            // 필수 키 확인
            if (!isset($definition['key']) || !isset($definition['title'])) {
                continue;
            }

            $key = $definition['key'];
            $title = $definition['title'];
            $type = $definition['type'] ?? MemoType::STRING;
            $options = $definition['options'] ?? [];

            $fields[] = MemoField::make($key, $title, $type, $options);
        }

        return $fields;
    }

    /**
     * 커스텀 필드 추가 (서브클래스에서 오버라이드 가능)
     */
    protected function additionalFields(): array
    {
        return [];
    }

    /**
     * 최종 필드 조합
     */
    final public function build(): array
    {
        return array_merge(
            $this->fields(),
            $this->additionalFields()
        );
    }
}
