<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Auth;

use BigDataCorp\SDK\Exceptions\ValidationException;

readonly class AuthConfig
{
    public function __construct(
        public string $accessToken,
        public string $tokenId,
        public bool $autoRefresh = true,
        public int $refreshThresholdSeconds = 300,
        public ?string $cacheDriver = 'file',
        public ?string $cachePrefix = 'bigdata_',
        public int $cacheTtl = 3600
    ) {
        $this->validate();
    }

    public static function fromArray(array $config): self
    {
        if (!isset($config['access_token']) || !isset($config['token_id'])) {
            throw new ValidationException('access_token and token_id are required');
        }

        return new self(
            accessToken: $config['access_token'],
            tokenId: $config['token_id'],
            autoRefresh: $config['auto_refresh'] ?? true,
            refreshThresholdSeconds: $config['refresh_threshold_seconds'] ?? 300,
            cacheDriver: $config['cache_driver'] ?? 'file',
            cachePrefix: $config['cache_prefix'] ?? 'bigdata_',
            cacheTtl: $config['cache_ttl'] ?? 3600
        );
    }

    public static function fromEnvironment(): self
    {
        $accessToken = $_ENV['BIGDATA_ACCESS_TOKEN'] ?? null;
        $tokenId = $_ENV['BIGDATA_TOKEN_ID'] ?? null;

        if (!$accessToken || !$tokenId) {
            throw new ValidationException(
                'BIGDATA_ACCESS_TOKEN and BIGDATA_TOKEN_ID environment variables are required'
            );
        }

        return new self(
            accessToken: $accessToken,
            tokenId: $tokenId,
            autoRefresh: filter_var($_ENV['BIGDATA_AUTO_REFRESH'] ?? 'true', FILTER_VALIDATE_BOOLEAN),
            refreshThresholdSeconds: (int) ($_ENV['BIGDATA_REFRESH_THRESHOLD'] ?? 300),
            cacheDriver: $_ENV['BIGDATA_CACHE_DRIVER'] ?? 'file',
            cachePrefix: $_ENV['BIGDATA_CACHE_PREFIX'] ?? 'bigdata_',
            cacheTtl: (int) ($_ENV['BIGDATA_CACHE_TTL'] ?? 3600)
        );
    }

    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_id' => $this->tokenId,
            'auto_refresh' => $this->autoRefresh,
            'refresh_threshold_seconds' => $this->refreshThresholdSeconds,
            'cache_driver' => $this->cacheDriver,
            'cache_prefix' => $this->cachePrefix,
            'cache_ttl' => $this->cacheTtl,
        ];
    }

    private function validate(): void
    {
        if (empty($this->accessToken)) {
            throw new ValidationException('Access token cannot be empty');
        }

        if (empty($this->tokenId)) {
            throw new ValidationException('Token ID cannot be empty');
        }

        if ($this->refreshThresholdSeconds < 0) {
            throw new ValidationException('Refresh threshold cannot be negative');
        }

        if ($this->cacheTtl < 0) {
            throw new ValidationException('Cache TTL cannot be negative');
        }
    }
}
