<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Raised to stop a request with an HTTP status (404 not found, 403 forbidden). */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message, $status);
    }
}
