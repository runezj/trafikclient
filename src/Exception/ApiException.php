<?php

declare(strict_types=1);

namespace Runezj\TrafikClient\Exception;

/**
 * Thrown when the API responds with a non-2xx status.
 *
 * The API returns errors as `{"error": "..."}`; when present that message is
 * surfaced through {@see getMessage()} and {@see getApiError()}.
 */
final class ApiException extends \RuntimeException implements TrafikException
{
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly ?string $apiError = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * HTTP status code returned by the API (e.g. 400, 500).
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * The `error` string from the API body, or null when none was provided.
     */
    public function getApiError(): ?string
    {
        return $this->apiError;
    }
}
