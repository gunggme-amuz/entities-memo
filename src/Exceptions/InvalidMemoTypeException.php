<?php

namespace EntitiesMemo\Exceptions;

use Exception;

class InvalidMemoTypeException extends Exception
{
    public function __construct(string $message = "Invalid memo type", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
