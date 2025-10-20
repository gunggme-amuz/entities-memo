<?php

namespace EntitiesMemo\Services;

use EntitiesMemo\Support\MemoType;
use EntitiesMemo\Exceptions\InvalidMemoTypeException;

class TypeCaster
{
    /**
     * Cast a value to a specific type.
     */
    public function cast(mixed $value, MemoType $type): mixed
    {
        if (!$type->validate($value)) {
            throw new InvalidMemoTypeException(
                "Value cannot be casted to type: {$type->value}"
            );
        }

        return $type->cast($value);
    }

    /**
     * Convert a value from one type to another.
     */
    public function convert(mixed $value, MemoType $fromType, MemoType $toType): mixed
    {
        // If same type, return as is
        if ($fromType === $toType) {
            return $value;
        }

        // Special conversion cases
        if ($fromType === MemoType::JSON && $toType === MemoType::ARRAY) {
            return is_string($value) ? json_decode($value, true) : $value;
        }

        if ($fromType === MemoType::ARRAY && $toType === MemoType::JSON) {
            return is_array($value) ? json_encode($value) : $value;
        }

        // Default: cast through the target type
        return $toType->cast($value);
    }

    /**
     * Infer the type from a value.
     */
    public function inferType(mixed $value): MemoType
    {
        return match (true) {
            is_null($value) => MemoType::STRING,
            is_bool($value) => MemoType::BOOLEAN,
            is_int($value) => MemoType::INTEGER,
            is_float($value) => MemoType::FLOAT,
            is_array($value) => MemoType::ARRAY,
            $value instanceof \DateTimeInterface => MemoType::DATETIME,
            $this->isJson($value) => MemoType::JSON,
            default => MemoType::STRING,
        };
    }

    /**
     * Check if a string is valid JSON.
     */
    protected function isJson(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
