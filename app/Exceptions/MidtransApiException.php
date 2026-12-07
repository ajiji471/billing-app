<?php

namespace App\Exceptions;

use Exception;

class MidtransApiException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?int $midtransStatusCode = null,
        public readonly ?array $payload = null,
    ) {
        parent::__construct($message);
    }
}
