<?php

namespace App\Exceptions;

use RuntimeException;

class PaymentGatewayException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 502,
        public readonly ?int $retryAfter = null,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message);
    }
}
