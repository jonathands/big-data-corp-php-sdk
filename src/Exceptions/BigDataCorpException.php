<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

abstract class BigDataCorpException extends \Exception
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        protected readonly ?array $context = null,
        protected readonly ?string $requestId = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function __toString(): string
    {
        $result = parent::__toString();

        if ($this->requestId) {
            $result .= " [Request ID: {$this->requestId}]";
        }

        if ($this->context) {
            $result .= ' [Context: ' . json_encode($this->context, JSON_THROW_ON_ERROR) . ']';
        }

        return $result;
    }

    public function getContext(): ?array
    {
        return $this->context;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function toArray(): array
    {
        return [
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'context' => $this->getContext(),
            'request_id' => $this->getRequestId(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
        ];
    }
}
