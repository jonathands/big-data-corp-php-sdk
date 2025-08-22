<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class RateLimitException extends BigDataCorpException
{
    public function __construct(
        string $message = 'Rate limit exceeded',
        int $code = 429,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null,
        protected readonly ?int $retryAfterSeconds = null,
        protected readonly ?\DateTimeInterface $resetTime = null,
        protected readonly ?int $remainingRequests = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }

    public function getRetryAfterSeconds(): ?int
    {
        return $this->retryAfterSeconds;
    }

    public function getResetTime(): ?\DateTimeInterface
    {
        return $this->resetTime;
    }

    public function getRemainingRequests(): ?int
    {
        return $this->remainingRequests;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'retry_after_seconds' => $this->retryAfterSeconds,
            'reset_time' => $this->resetTime?->format('c'),
            'remaining_requests' => $this->remainingRequests,
        ]);
    }
}
