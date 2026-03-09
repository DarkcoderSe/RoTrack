<?php

namespace App\Exceptions;

use RuntimeException;

class RobloxApiException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message, public int $statusCode = 0)
    {
        parent::__construct($message);
    }
}
