<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class EventHubApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 400,
        public readonly string $errorCode = 'API_ERROR'
    ) {
        parent::__construct($message, $statusCode);
    }
}
