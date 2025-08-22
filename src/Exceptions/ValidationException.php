<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class ValidationException extends BigDataCorpException
{
    public function __construct(
        string $message = 'Validation failed',
        int $code = 400,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null,
        protected readonly ?array $validationErrors = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }

    public function getValidationErrors(): ?array
    {
        return $this->validationErrors;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'validation_errors' => $this->validationErrors,
        ]);
    }
}
