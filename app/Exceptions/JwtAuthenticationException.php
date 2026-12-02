<?php

namespace App\Exceptions;

use RuntimeException;

class JwtAuthenticationException extends RuntimeException
{
    public function __construct(string $message = 'Token is invalid.', int $code = 401)
    {
        parent::__construct($message, $code);
    }
}
