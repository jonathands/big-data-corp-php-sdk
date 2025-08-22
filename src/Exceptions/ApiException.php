<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Exceptions;

class ApiException extends BigDataCorpException
{
    public function __construct(
        string $message = 'API request failed',
        int $code = 0,
        ?\Throwable $previous = null,
        ?array $context = null,
        ?string $requestId = null,
        protected readonly ?int $httpStatusCode = null,
        protected readonly ?array $responseHeaders = null,
        protected readonly ?string $responseBody = null
    ) {
        parent::__construct($message, $code, $previous, $context, $requestId);
    }

    public function getHttpStatusCode(): ?int
    {
        return $this->httpStatusCode;
    }

    public function getResponseHeaders(): ?array
    {
        return $this->responseHeaders;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'http_status_code' => $this->httpStatusCode,
            'response_headers' => $this->responseHeaders,
            'response_body' => $this->responseBody,
        ]);
    }
}
