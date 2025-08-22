<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Middleware;

use BigDataCorp\SDK\Exceptions\RateLimitException;
use BigDataCorp\SDK\Utils\RateLimiter;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class RateLimitMiddleware
{
    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly string $identifier = 'default'
    ) {}

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $this->checkRateLimit();

            return $handler($request, $options)->then(
                function (ResponseInterface $response) {
                    $this->updateRateLimitFromResponse($response);

                    return $response;
                },
                function (mixed $reason) {
                    if ($this->isRateLimitError($reason)) {
                        $this->handleRateLimitError($reason);
                    }

                    throw $reason;
                }
            );
        };
    }

    private function checkRateLimit(): void
    {
        if (!$this->rateLimiter->canMakeRequest($this->identifier)) {
            $info = $this->rateLimiter->getRateLimitInfo($this->identifier);

            $this->logger->warning('Rate limit exceeded', $info);

            throw new RateLimitException(
                'Rate limit exceeded. Try again later.',
                429,
                context: $info,
                retryAfterSeconds: $this->calculateRetryAfter($info['reset_time']),
                resetTime: $info['reset_time'],
                remainingRequests: $info['remaining']
            );
        }

        $this->rateLimiter->recordRequest($this->identifier);

        $remaining = $this->rateLimiter->getRemaining($this->identifier);
        $this->logger->debug("Rate limit check passed. Remaining requests: {$remaining}");
    }

    private function updateRateLimitFromResponse(ResponseInterface $response): void
    {
        $headers = $response->getHeaders();

        if (isset($headers['X-RateLimit-Remaining'])) {
            $remaining = (int) $headers['X-RateLimit-Remaining'][0];
            $this->logger->debug("Server reported rate limit remaining: {$remaining}");
        }

        if (isset($headers['X-RateLimit-Limit'])) {
            $limit = (int) $headers['X-RateLimit-Limit'][0];
            $this->logger->debug("Server reported rate limit: {$limit}");
        }

        if (isset($headers['X-RateLimit-Reset'])) {
            $reset = (int) $headers['X-RateLimit-Reset'][0];
            $resetTime = new \DateTimeImmutable('@' . $reset);
            $this->logger->debug("Server reported rate limit reset time: {$resetTime->format('c')}");
        }

        if ($response->getStatusCode() === 429) {
            $this->logger->warning('Server returned 429 Too Many Requests');
        }
    }

    private function isRateLimitError(mixed $reason): bool
    {
        if ($reason instanceof RateLimitException) {
            return true;
        }

        if ($reason instanceof \Exception && method_exists($reason, 'getCode')) {
            return $reason->getCode() === 429;
        }

        return false;
    }

    private function handleRateLimitError(mixed $reason): void
    {
        $this->logger->error('Rate limit error encountered', [
            'exception' => $reason->getMessage(),
            'rate_limit_info' => $this->rateLimiter->getRateLimitInfo($this->identifier),
        ]);
    }

    private function calculateRetryAfter(\DateTimeImmutable $resetTime): int
    {
        $now = new \DateTimeImmutable();
        $diff = $resetTime->getTimestamp() - $now->getTimestamp();

        return max(1, $diff);
    }
}
