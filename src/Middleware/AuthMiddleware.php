<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Middleware;

use BigDataCorp\SDK\Auth\AuthConfig;
use BigDataCorp\SDK\Auth\Credentials;
use BigDataCorp\SDK\Auth\TokenCacheInterface;
use BigDataCorp\SDK\Auth\TokenManager;
use BigDataCorp\SDK\Exceptions\AuthenticationException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class AuthMiddleware
{
    private Credentials $credentials;

    public function __construct(
        private readonly AuthConfig $authConfig,
        private readonly TokenManager $tokenManager,
        private readonly ?TokenCacheInterface $tokenCache = null,
        private readonly LoggerInterface $logger = new NullLogger()
    ) {
        $this->credentials = new Credentials(
            $this->authConfig->accessToken,
            $this->authConfig->tokenId
        );

        $this->loadFromCacheIfAvailable();
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $request = $this->addAuthHeaders($request);

            if ($this->shouldRefreshToken()) {
                $this->logger->debug('Token refresh needed, but skipping refresh in middleware');
            }

            return $handler($request, $options)->then(
                function (ResponseInterface $response) {
                    $this->handleAuthResponse($response);

                    return $response;
                },
                function (mixed $reason) {
                    if ($reason instanceof \Exception && $this->isAuthError($reason)) {
                        $this->logger->warning('Authentication error detected', [
                            'exception' => $reason->getMessage(),
                        ]);
                    }

                    throw $reason;
                }
            );
        };
    }

    public function getCredentials(): Credentials
    {
        return $this->credentials;
    }

    public function updateCredentials(Credentials $credentials): void
    {
        $this->credentials = $credentials;
        $this->saveToCacheIfAvailable();

        $this->logger->debug('Credentials updated');
    }

    private function addAuthHeaders(RequestInterface $request): RequestInterface
    {
        if (!$this->credentials->isValid()) {
            throw new AuthenticationException('Invalid credentials provided');
        }

        $headers = $this->credentials->toHeaders();

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $request = $request->withHeader('Content-Type', 'application/json');
        $request = $request->withHeader('Accept', 'application/json');

        $this->logger->debug('Authentication headers added to request');

        return $request;
    }

    private function shouldRefreshToken(): bool
    {
        if (!$this->authConfig->autoRefresh) {
            return false;
        }

        return $this->tokenManager->shouldRefresh(
            $this->credentials,
            $this->authConfig->refreshThresholdSeconds
        );
    }

    private function handleAuthResponse(ResponseInterface $response): void
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode === 401) {
            $this->logger->warning('Received 401 Unauthorized response');
            $this->invalidateCache();
        } elseif ($statusCode === 403) {
            $this->logger->warning('Received 403 Forbidden response');
        }

        $this->extractRateLimitInfo($response);
    }

    private function extractRateLimitInfo(ResponseInterface $response): void
    {
        $headers = $response->getHeaders();

        if (isset($headers['X-RateLimit-Remaining'])) {
            $remaining = (int) $headers['X-RateLimit-Remaining'][0];
            $this->logger->debug('Rate limit remaining: ' . $remaining);
        }

        if (isset($headers['X-RateLimit-Reset'])) {
            $reset = (int) $headers['X-RateLimit-Reset'][0];
            $this->logger->debug('Rate limit resets at: ' . date('c', $reset));
        }
    }

    private function isAuthError(\Exception $exception): bool
    {
        return $exception instanceof AuthenticationException
               || (method_exists($exception, 'getCode') && $exception->getCode() === 401);
    }

    private function loadFromCacheIfAvailable(): void
    {
        if ($this->tokenCache === null) {
            return;
        }

        $cacheKey = $this->getCacheKey();
        $cachedCredentials = $this->tokenCache->retrieve($cacheKey);

        if ($cachedCredentials !== null && $cachedCredentials->isValid()) {
            $this->credentials = $cachedCredentials;
            $this->logger->debug('Loaded credentials from cache');
        }
    }

    private function saveToCacheIfAvailable(): void
    {
        if ($this->tokenCache === null) {
            return;
        }

        $cacheKey = $this->getCacheKey();
        $this->tokenCache->store($cacheKey, $this->credentials);

        $this->logger->debug('Saved credentials to cache');
    }

    private function invalidateCache(): void
    {
        if ($this->tokenCache === null) {
            return;
        }

        $cacheKey = $this->getCacheKey();
        $this->tokenCache->invalidate($cacheKey);

        $this->logger->debug('Invalidated credentials cache');
    }

    private function getCacheKey(): string
    {
        return hash('sha256', $this->authConfig->accessToken . ':' . $this->authConfig->tokenId);
    }
}
