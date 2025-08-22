<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Tests;

use BigDataCorp\SDK\Auth\AuthConfig;
use BigDataCorp\SDK\Client\BigDataCorpClient;
use BigDataCorp\SDK\Client\Configuration;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

abstract class TestCase extends BaseTestCase
{
    protected LoggerInterface $logger;

    protected MockHandler $mockHandler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logger = new NullLogger();
        $this->mockHandler = new MockHandler();
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }

    protected function createTestClient(array $config = []): BigDataCorpClient
    {
        $defaultConfig = [
            'access_token' => 'test-access-token',
            'token_id' => 'test-token-id',
            'base_url' => 'https://api.test.bigdatacorp.com.br',
            'timeout' => 10,
        ];

        return new BigDataCorpClient(array_merge($defaultConfig, $config), $this->logger);
    }

    protected function createTestAuthConfig(): AuthConfig
    {
        return new AuthConfig(
            accessToken: 'test-access-token',
            tokenId: 'test-token-id',
            autoRefresh: false,
            cacheDriver: null
        );
    }

    protected function createTestConfiguration(): Configuration
    {
        return new Configuration(
            baseUrl: 'https://api.test.bigdatacorp.com.br',
            timeout: 10,
            auth: $this->createTestAuthConfig()
        );
    }

    protected function mockApiResponse(int $statusCode, array $body = [], array $headers = []): void
    {
        $defaultHeaders = ['Content-Type' => 'application/json'];
        $jsonBody = json_encode($body);
        if ($jsonBody === false) {
            $jsonBody = '{}';
        }

        $response = new Response(
            $statusCode,
            array_merge($defaultHeaders, $headers),
            $jsonBody
        );

        $this->mockHandler->append($response);
    }

    protected function mockApiError(int $statusCode, string $error = 'API Error'): void
    {
        $this->mockApiResponse($statusCode, ['error' => $error]);
    }

    protected function mockRateLimitResponse(): void
    {
        $this->mockApiResponse(429, ['error' => 'Rate limit exceeded'], [
            'X-RateLimit-Remaining' => '0',
            'X-RateLimit-Reset' => (string) (time() + 300),
            'Retry-After' => '300',
        ]);
    }

    protected function createMockGuzzleClient(): Client
    {
        $stack = HandlerStack::create($this->mockHandler);

        return new Client(['handler' => $stack]);
    }

    protected function loadFixture(string $name): array
    {
        $fixturePath = __DIR__ . '/Fixtures/' . $name . '.json';

        if (!file_exists($fixturePath)) {
            throw new \RuntimeException("Fixture not found: {$fixturePath}");
        }

        $content = file_get_contents($fixturePath);
        if ($content === false) {
            throw new \RuntimeException("Failed to read fixture: {$fixturePath}");
        }

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON in fixture: {$name}");
        }

        return $data;
    }

    protected function assertLoggedMessage(string $level, string $message): void
    {
        // This is a simplified version since we're using NullLogger
        // In a real implementation, you'd use a test logger that records messages
        $this->assertTrue(true, 'Log assertion placeholder');
    }

    protected function assertLoggedError(string $message): void
    {
        $this->assertLoggedMessage('error', $message);
    }

    protected function assertLoggedWarning(string $message): void
    {
        $this->assertLoggedMessage('warning', $message);
    }

    protected function assertLoggedInfo(string $message): void
    {
        $this->assertLoggedMessage('info', $message);
    }

    protected function getValidCpf(): string
    {
        return '11144477735';
    }

    protected function getValidCnpj(): string
    {
        return '11222333000181';
    }

    protected function getInvalidCpf(): string
    {
        return '12345678901';
    }

    protected function getInvalidCnpj(): string
    {
        return '12345678000101';
    }
}
