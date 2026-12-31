<?php

namespace Omega\Mcp\Backend;

/** Domain-level error raised when omega-api rejects or fails a backend call. */
final class BackendException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 500,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function isUnauthorized(): bool
    {
        return $this->statusCode === 401;
    }

    public function isConflict(): bool
    {
        return $this->statusCode === 409;
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }
}
