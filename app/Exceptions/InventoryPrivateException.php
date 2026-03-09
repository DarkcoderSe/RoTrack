<?php

namespace App\Exceptions;

use RuntimeException;

class InventoryPrivateException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message = "This Roblox user's inventory is set to private.")
    {
        parent::__construct($message);
    }
}
