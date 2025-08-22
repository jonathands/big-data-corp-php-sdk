<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class TimeoutException extends BigDataCorpException
{
    public function __construct(
        string $message = 'Request timeout',
        int $code = 408,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null,
        protected readonly ?int $timeoutSeconds = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }

    public function getTimeoutSeconds(): ?int
    {
        return $this->timeoutSeconds;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'timeout_seconds' => $this->timeoutSeconds,
        ]);
    }
}
