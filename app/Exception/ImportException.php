<?php

namespace App\Exception;

use Exception;

class ImportException extends Exception{
    function __construct(private string $msg, private array $errors, private int $importedCount) {}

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
            'imported_count'  => $this->importedCount,
            'errors'          => $this->errors,
        ], 422);
    }
}