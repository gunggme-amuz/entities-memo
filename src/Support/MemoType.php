<?php

namespace EntitiesMemo\Support;

use Carbon\Carbon;

enum MemoType: string
{
    case STRING = 'string';
    case INTEGER = 'integer';
    case FLOAT = 'float';
    case BOOLEAN = 'boolean';
    case JSON = 'json';
    case ARRAY = 'array';
    case DATE = 'date';
    case DATETIME = 'datetime';
    case TEXT = 'text';

    /**
     * Cast a value to the appropriate type.
     */
    public function cast(mixed $value): mixed
    {
        if (is_null($value)) {
            return null;
        }

        return match($this) {
            self::STRING, self::TEXT => (string) $value,
            self::INTEGER => (int) $value,
            self::FLOAT => (float) $value,
            self::BOOLEAN => $this->castBoolean($value),
            self::JSON, self::ARRAY => $this->castArray($value),
            self::DATE => Carbon::parse($value)->startOfDay(),
            self::DATETIME => Carbon::parse($value),
        };
    }

    /**
     * Validate if a value matches this type.
     */
    public function validate(mixed $value): bool
    {
        if (is_null($value)) {
            return true;
        }

        return match($this) {
            self::STRING, self::TEXT => is_string($value) || is_numeric($value),
            self::INTEGER => is_int($value) || ctype_digit((string)$value),
            self::FLOAT => is_numeric($value),
            self::BOOLEAN => is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false'], true),
            self::JSON, self::ARRAY => is_array($value) || $this->isValidJson($value),
            self::DATE, self::DATETIME => $this->isValidDate($value),
        };
    }

    /**
     * Cast a value to boolean.
     */
    protected function castBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        return in_array(strtolower((string)$value), ['true', '1', 'yes', 'on'], true);
    }

    /**
     * Cast a value to array.
     */
    protected function castArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $this->isValidJson($value)) {
            return json_decode($value, true);
        }

        return (array) $value;
    }

    /**
     * Check if a value is valid JSON.
     */
    protected function isValidJson(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Check if a value is a valid date.
     */
    protected function isValidDate(mixed $value): bool
    {
        if ($value instanceof \DateTimeInterface) {
            return true;
        }

        try {
            Carbon::parse($value);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get all available types.
     */
    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }
}
