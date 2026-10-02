<?php

namespace App\Exception;

use Exception;

class ValidationBagsException extends Exception{
    function __construct(private string $msg, private array $errors) {}

     /**
    * Report the exception.
    */
    public function report(): bool
    {
        return false;
    }

    /**
    * Render the exception as an HTTP response.
    */
    public function render()
    {
        return response()->json([
            'message'         => $this->msg,
            'errors'          => $this->errors,
        ], 422);
    }
}