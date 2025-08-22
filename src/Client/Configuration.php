<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Client;

use BigDataCorp\SDK\Auth\AuthConfig;
use BigDataCorp\SDK\Exceptions\ValidationException;

readonly class Configuration
{
    public function __construct(
        public string $baseUrl = 'https://plataforma.bigdatacorp.com.br',
        public int $timeout = 30,
        public int $connectTimeout = 10,
        public int $maxRetries = 3,
        public bool $debug = false,
        public ?AuthConfig $auth = null,
        public array $headers = [],
        public bool $verifySSL = true,
        public ?string $userAgent = null
    ) {
        $this->validate();
    }

    public static function fromArray(array $config): self
    {
        return new self(
            baseUrl: $config['base_url'] ?? 'https://plataforma.bigdatacorp.com.br',
            timeout: $config['timeout'] ?? 30,
            connectTimeout: $config['connect_timeout'] ?? 10,
            maxRetries: $config['max_retries'] ?? 3,
            debug: $config['debug'] ?? false,
            auth: isset($config['auth']) ? AuthConfig::fromArray($config['auth']) : null,
            headers: $config['headers'] ?? [],
            verifySSL: $config['verify_ssl'] ?? true,
            userAgent: $config['user_agent'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'base_url' => $this->baseUrl,
            'timeout' => $this->timeout,
            'connect_timeout' => $this->connectTimeout,
            'max_retries' => $this->maxRetries,
            'debug' => $this->debug,
            'auth' => $this->auth?->toArray(),
            'headers' => $this->headers,
            'verify_ssl' => $this->verifySSL,
            'user_agent' => $this->userAgent,
        ];
    }

    public function getUserAgent(): string
    {
        if ($this->userAgent !== null) {
            return $this->userAgent;
        }

        return sprintf(
            'BigDataCorp-PHP-SDK/%s (PHP/%s)',
            $this->getSDKVersion(),
            PHP_VERSION
        );
    }

    private function validate(): void
    {
        if (empty($this->baseUrl)) {
            throw new ValidationException('Base URL cannot be empty');
        }

        if (!filter_var($this->baseUrl, FILTER_VALIDATE_URL)) {
            throw new ValidationException('Base URL must be a valid URL');
        }

        if ($this->timeout <= 0) {
            throw new ValidationException('Timeout must be greater than 0');
        }

        if ($this->connectTimeout <= 0) {
            throw new ValidationException('Connect timeout must be greater than 0');
        }

        if ($this->maxRetries < 0) {
            throw new ValidationException('Max retries cannot be negative');
        }
    }

    private function getSDKVersion(): string
    {
        static $version = null;

        if ($version === null) {
            $composerFile = dirname(__DIR__, 2) . '/composer.json';
            if (file_exists($composerFile)) {
                $content = file_get_contents($composerFile);
                if ($content !== false) {
                    $composer = json_decode($content, true);
                    $version = $composer['version'] ?? '1.0.0';
                } else {
                    $version = '1.0.0';
                }
            } else {
                $version = '1.0.0';
            }
        }

        return $version;
    }
}
