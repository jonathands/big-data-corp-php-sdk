<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class NetworkException extends BigDataCorpException
{
    public function __construct(
        string $message = 'Network error occurred',
        int $code = 0,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }
}
