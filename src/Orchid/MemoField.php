<?php

namespace EntitiesMemo\Orchid;

use EntitiesMemo\Support\MemoType;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Fields\CheckBox;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Fields\DateTimer;

/**
 * Orchid Field Helper for Memos
 *
 * 메모 필드를 쉽게 생성할 수 있는 헬퍼 클래스
 */
class MemoField
{
    /**
     * 메모 필드 생성 (자동 타입 감지)
     */
    public static function make(
        string $key,
        string $title,
        ?MemoType $type = null,
        array $options = []
    ): Field {
        $type = $type ?? MemoType::STRING;

        return match($type) {
            MemoType::INTEGER => self::integer($key, $title, $options),
            MemoType::FLOAT => self::float($key, $title, $options),
            MemoType::BOOLEAN => self::boolean($key, $title, $options),
            MemoType::TEXT => self::text($key, $title, $options),
            MemoType::ARRAY, MemoType::JSON => self::select($key, $title, $options),
            MemoType::DATE => self::date($key, $title, $options),
            MemoType::DATETIME => self::datetime($key, $title, $options),
            default => self::string($key, $title, $options),
        };
    }

    /**
     * 문자열 필드
     */
    public static function string(string $key, string $title, array $options = []): Input
    {
        return Input::make("memos.{$key}")
            ->title($title)
            ->placeholder($options['placeholder'] ?? '')
            ->help($options['help'] ?? '')
            ->when(isset($options['required']), fn($field) => $field->required());
    }

    /**
     * 정수 필드
     */
    public static function integer(string $key, string $title, array $options = []): Input
    {
        $field = Input::make("memos.{$key}")
            ->title($title)
            ->type('number')
            ->help($options['help'] ?? '');

        if (isset($options['min'])) {
            $field->min($options['min']);
        }

        if (isset($options['max'])) {
            $field->max($options['max']);
        }

        if (isset($options['required'])) {
            $field->required();
        }

        return $field;
    }

    /**
     * 실수 필드
     */
    public static function float(string $key, string $title, array $options = []): Input
    {
        $field = Input::make("memos.{$key}")
            ->title($title)
            ->type('number')
            ->step($options['step'] ?? '0.01')
            ->help($options['help'] ?? '');

        if (isset($options['min'])) {
            $field->min($options['min']);
        }

        if (isset($options['max'])) {
            $field->max($options['max']);
        }

        if (isset($options['required'])) {
            $field->required();
        }

        return $field;
    }

    /**
     * 불린 필드 (체크박스)
     */
    public static function boolean(string $key, string $title, array $options = []): CheckBox
    {
        return CheckBox::make("memos.{$key}")
            ->title($title)
            ->placeholder($options['placeholder'] ?? '')
            ->help($options['help'] ?? '')
            ->sendTrueOrFalse();
    }

    /**
     * 텍스트 필드 (여러 줄)
     */
    public static function text(string $key, string $title, array $options = []): TextArea
    {
        return TextArea::make("memos.{$key}")
            ->title($title)
            ->rows($options['rows'] ?? 5)
            ->placeholder($options['placeholder'] ?? '')
            ->help($options['help'] ?? '')
            ->when(isset($options['required']), fn($field) => $field->required());
    }

    /**
     * 선택 필드
     */
    public static function select(string $key, string $title, array $options = []): Select
    {
        $field = Select::make("memos.{$key}")
            ->title($title)
            ->help($options['help'] ?? '');

        if (isset($options['options'])) {
            $field->options($options['options']);
        }

        if (isset($options['multiple']) && $options['multiple']) {
            $field->multiple();
        }

        if (isset($options['empty'])) {
            $field->empty($options['empty']);
        }

        if (isset($options['required'])) {
            $field->required();
        }

        return $field;
    }

    /**
     * 날짜 필드
     */
    public static function date(string $key, string $title, array $options = []): DateTimer
    {
        return DateTimer::make("memos.{$key}")
            ->title($title)
            ->format('Y-m-d')
            ->help($options['help'] ?? '')
            ->when(isset($options['required']), fn($field) => $field->required());
    }

    /**
     * 날짜시간 필드
     */
    public static function datetime(string $key, string $title, array $options = []): DateTimer
    {
        return DateTimer::make("memos.{$key}")
            ->title($title)
            ->format('Y-m-d H:i:s')
            ->help($options['help'] ?? '')
            ->allowInput()
            ->when(isset($options['required']), fn($field) => $field->required());
    }

    /**
     * 여러 메모 필드를 한번에 생성
     */
    public static function makeMany(array $definitions): array
    {
        $fields = [];

        foreach ($definitions as $definition) {
            $fields[] = self::make(
                $definition['key'],
                $definition['title'],
                $definition['type'] ?? MemoType::STRING,
                $definition['options'] ?? []
            );
        }

        return $fields;
    }
}
