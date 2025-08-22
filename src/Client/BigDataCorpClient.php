<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Client;

use BigDataCorp\SDK\Auth\AuthConfig;
use BigDataCorp\SDK\Auth\FileTokenCache;
use BigDataCorp\SDK\Auth\TokenCacheInterface;
use BigDataCorp\SDK\Auth\TokenManager;
use BigDataCorp\SDK\Endpoints\AsyncEndpoint;
use BigDataCorp\SDK\Endpoints\EmpresasEndpoint;
use BigDataCorp\SDK\Endpoints\EventsEndpoint;
use BigDataCorp\SDK\Endpoints\MonitoringEndpoint;
use BigDataCorp\SDK\Endpoints\PessoasEndpoint;
use BigDataCorp\SDK\Endpoints\PricingEndpoint;
use BigDataCorp\SDK\Endpoints\TokensEndpoint;
use BigDataCorp\SDK\Endpoints\ViewsEndpoint;
use BigDataCorp\SDK\Middleware\AuthMiddleware;
use BigDataCorp\SDK\Middleware\RateLimitMiddleware;
use BigDataCorp\SDK\Utils\RateLimiter;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class BigDataCorpClient
{
    private readonly Configuration $config;

    private readonly HttpClient $httpClient;

    private readonly TokenManager $tokenManager;

    private readonly ?TokenCacheInterface $tokenCache;

    private readonly LoggerInterface $logger;

    public function __construct(array $config = [], ?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
        $this->config = $this->createConfiguration($config);
        $this->tokenManager = new TokenManager();
        $this->tokenCache = $this->createTokenCache();
        $this->httpClient = $this->createHttpClient();

        $this->logger->info('BigDataCorp SDK client initialized', [
            'base_url' => $this->config->baseUrl,
            'timeout' => $this->config->timeout,
        ]);
    }

    public static function create(array $config = []): self
    {
        return new self($config);
    }

    public static function fromEnvironment(): self
    {
        return new self([
            'auth' => AuthConfig::fromEnvironment()->toArray(),
        ]);
    }

    public function pessoas(): PessoasEndpoint
    {
        return new PessoasEndpoint($this->httpClient, $this->logger);
    }

    public function empresas(): EmpresasEndpoint
    {
        return new EmpresasEndpoint($this->httpClient, $this->logger);
    }

    public function views(): ViewsEndpoint
    {
        return new ViewsEndpoint($this->httpClient, $this->logger);
    }

    public function tokens(): TokensEndpoint
    {
        return new TokensEndpoint($this->httpClient, $this->logger);
    }

    public function async(): AsyncEndpoint
    {
        return new AsyncEndpoint($this->httpClient, $this->logger);
    }

    public function events(): EventsEndpoint
    {
        return new EventsEndpoint($this->httpClient, $this->logger);
    }

    public function pricing(): PricingEndpoint
    {
        return new PricingEndpoint($this->httpClient, $this->logger);
    }

    public function monitoring(): MonitoringEndpoint
    {
        return new MonitoringEndpoint($this->httpClient, $this->logger);
    }

    public function getConfiguration(): Configuration
    {
        return $this->config;
    }

    public function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }

    private function createConfiguration(array $config): Configuration
    {
        if (isset($config['access_token'], $config['token_id'])) {
            $config['auth'] = [
                'access_token' => $config['access_token'],
                'token_id' => $config['token_id'],
            ];
            unset($config['access_token'], $config['token_id']);
        }

        return Configuration::fromArray($config);
    }

    private function createTokenCache(): ?TokenCacheInterface
    {
        if ($this->config->auth?->cacheDriver === null) {
            return null;
        }

        return match ($this->config->auth->cacheDriver) {
            'file' => new FileTokenCache(
                prefix: $this->config->auth->cachePrefix ?? 'bigdata_',
                defaultTtl: $this->config->auth->cacheTtl
            ),
            'memory' => null, // TODO: Implement MemoryTokenCache
            'redis' => null,  // TODO: Implement RedisTokenCache
            default => null,
        };
    }

    private function createHttpClient(): HttpClient
    {
        if ($this->config->auth === null) {
            throw new \InvalidArgumentException('Authentication configuration is required');
        }

        $authMiddleware = new AuthMiddleware(
            $this->config->auth,
            $this->tokenManager,
            $this->tokenCache,
            $this->logger
        );

        $rateLimiter = new RateLimiter(5000, 300);
        $rateLimitMiddleware = new RateLimitMiddleware(
            $rateLimiter,
            $this->logger,
            'bigdatacorp_api'
        );

        return new HttpClient(
            $this->config,
            $authMiddleware,
            $rateLimitMiddleware,
            $this->logger
        );
    }
}
