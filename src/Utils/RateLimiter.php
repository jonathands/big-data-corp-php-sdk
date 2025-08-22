<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Utils;

use BigDataCorp\SDK\Exceptions\RateLimitException;
use Psr\Cache\CacheItemPoolInterface;

class RateLimiter
{
    public function __construct(
        private readonly int $maxRequests = 5000,
        private readonly int $windowSeconds = 300, // 5 minutes
        private readonly ?CacheItemPoolInterface $cache = null
    ) {}

    public function canMakeRequest(string $identifier): bool
    {
        $bucket = $this->getTokenBucket($identifier);

        return $bucket['tokens'] > 0;
    }

    public function recordRequest(string $identifier): void
    {
        if (!$this->canMakeRequest($identifier)) {
            throw new RateLimitException(
                'Rate limit exceeded',
                429,
                context: ['identifier' => $identifier]
            );
        }

        $bucket = $this->getTokenBucket($identifier);
        $bucket['tokens']--;
        $bucket['last_request'] = time();

        $this->saveTokenBucket($identifier, $bucket);
    }

    public function getRemaining(string $identifier): int
    {
        $bucket = $this->getTokenBucket($identifier);

        return max(0, $bucket['tokens']);
    }

    public function getResetTime(string $identifier): \DateTimeInterface
    {
        $bucket = $this->getTokenBucket($identifier);

        return new \DateTimeImmutable('@' . ($bucket['reset_time'] ?? time() + $this->windowSeconds));
    }

    public function waitUntilAllowed(string $identifier): void
    {
        if ($this->canMakeRequest($identifier)) {
            return;
        }

        $resetTime = $this->getResetTime($identifier);
        $now = new \DateTimeImmutable();

        if ($resetTime > $now) {
            $waitSeconds = $resetTime->getTimestamp() - $now->getTimestamp();
            sleep($waitSeconds);
        }
    }

    public function getRateLimitInfo(string $identifier): array
    {
        $bucket = $this->getTokenBucket($identifier);
        $resetTime = $this->getResetTime($identifier);

        return [
            'limit' => $this->maxRequests,
            'remaining' => max(0, $bucket['tokens']),
            'reset_time' => $resetTime,
            'window_seconds' => $this->windowSeconds,
        ];
    }

    private function getTokenBucket(string $identifier): array
    {
        $cacheKey = $this->getCacheKey($identifier);

        if ($this->cache !== null) {
            $item = $this->cache->getItem($cacheKey);

            if ($item->isHit()) {
                $bucket = $item->get();

                if (is_array($bucket)) {
                    return $this->refillBucket($bucket);
                }
            }
        }

        return $this->createNewBucket();
    }

    private function saveTokenBucket(string $identifier, array $bucket): void
    {
        if ($this->cache === null) {
            return;
        }

        $cacheKey = $this->getCacheKey($identifier);
        $item = $this->cache->getItem($cacheKey);

        $item->set($bucket);
        $item->expiresAfter($this->windowSeconds);

        $this->cache->save($item);
    }

    private function createNewBucket(): array
    {
        $now = time();

        return [
            'tokens' => $this->maxRequests,
            'last_refill' => $now,
            'reset_time' => $now + $this->windowSeconds,
            'last_request' => null,
        ];
    }

    private function refillBucket(array $bucket): array
    {
        $now = time();
        $timePassed = $now - ($bucket['last_refill'] ?? $now);

        if ($timePassed >= $this->windowSeconds) {
            return $this->createNewBucket();
        }

        $tokensToAdd = (int) (($timePassed / $this->windowSeconds) * $this->maxRequests);
        $bucket['tokens'] = min($this->maxRequests, $bucket['tokens'] + $tokensToAdd);
        $bucket['last_refill'] = $now;

        return $bucket;
    }

    private function getCacheKey(string $identifier): string
    {
        return 'rate_limit_' . hash('sha256', $identifier);
    }
}
