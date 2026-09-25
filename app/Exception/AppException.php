<?php

namespace App\Exception;

use Exception;

class AppException extends Exception{
    function __construct(string | array $message) {
        parent::__construct(is_array($message) ? json_encode($message) : $message);
    }
}