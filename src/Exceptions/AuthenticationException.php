<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class AuthenticationException extends BigDataCorpException
{
    public function __construct(
        string $message = 'Authentication failed',
        int $code = 401,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }
}
