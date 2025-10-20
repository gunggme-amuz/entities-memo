<?php

namespace EntitiesMemo\Exceptions;

use Exception;

class MemoNotFoundException extends Exception
{
    public function __construct(string $key, int $code = 0, ?\Throwable $previous = null)
    {
        $message = "Memo with key '{$key}' not found";
        parent::__construct($message, $code, $previous);
    }
}
