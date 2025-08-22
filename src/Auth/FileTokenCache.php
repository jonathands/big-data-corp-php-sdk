<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Auth;

class FileTokenCache implements TokenCacheInterface
{
    private readonly string $cacheDirectory;

    public function __construct(
        ?string $cacheDirectory = null,
        private readonly string $prefix = 'bigdata_token_',
        private readonly int $defaultTtl = 3600
    ) {
        $this->cacheDirectory = $cacheDirectory ?? sys_get_temp_dir() . '/bigdata_cache';
        $this->ensureCacheDirectoryExists();
    }

    public function store(string $key, Credentials $credentials): void
    {
        $cacheKey = $this->getCacheKey($key);
        $expiresAt = time() + $this->defaultTtl;

        $data = [
            'credentials' => $credentials->toArray(),
            'expires_at' => $expiresAt,
            'created_at' => time(),
        ];

        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR);
            $result = file_put_contents($cacheKey, $json, LOCK_EX);

            if ($result === false) {
                throw new \RuntimeException("Failed to write cache file: {$cacheKey}");
            }
        } catch (\JsonException $e) {
            throw new \RuntimeException('Failed to encode credentials for cache', previous: $e);
        }
    }

    public function retrieve(string $key): ?Credentials
    {
        $cacheKey = $this->getCacheKey($key);

        if (!file_exists($cacheKey)) {
            return null;
        }

        try {
            $content = file_get_contents($cacheKey);

            if ($content === false) {
                return null;
            }

            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

            if (!is_array($data) || !isset($data['credentials'], $data['expires_at'])) {
                $this->invalidate($key);

                return null;
            }

            if (time() > $data['expires_at']) {
                $this->invalidate($key);

                return null;
            }

            return Credentials::fromArray($data['credentials']);
        } catch (\JsonException) {
            $this->invalidate($key);

            return null;
        }
    }

    public function invalidate(string $key): void
    {
        $cacheKey = $this->getCacheKey($key);

        if (file_exists($cacheKey)) {
            unlink($cacheKey);
        }
    }

    public function clear(): void
    {
        $pattern = $this->cacheDirectory . '/' . $this->prefix . '*';
        $files = glob($pattern);

        if ($files !== false) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    public function has(string $key): bool
    {
        return $this->retrieve($key) !== null;
    }

    public function getTtl(string $key): ?int
    {
        $cacheKey = $this->getCacheKey($key);

        if (!file_exists($cacheKey)) {
            return null;
        }

        try {
            $content = file_get_contents($cacheKey);

            if ($content === false) {
                return null;
            }

            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

            if (!is_array($data) || !isset($data['expires_at'])) {
                return null;
            }

            $ttl = $data['expires_at'] - time();

            return $ttl > 0 ? (int) $ttl : null;
        } catch (\JsonException) {
            return null;
        }
    }

    private function getCacheKey(string $key): string
    {
        $hashedKey = hash('sha256', $key);

        return $this->cacheDirectory . '/' . $this->prefix . $hashedKey;
    }

    private function ensureCacheDirectoryExists(): void
    {
        if (!is_dir($this->cacheDirectory) && !mkdir($this->cacheDirectory, 0755, true)) {
            throw new \RuntimeException("Failed to create cache directory: {$this->cacheDirectory}");
        }
    }
}
