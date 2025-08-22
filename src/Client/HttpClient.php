<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Client;

use BigDataCorp\SDK\Exceptions\ApiException;
use BigDataCorp\SDK\Exceptions\NetworkException;
use BigDataCorp\SDK\Exceptions\TimeoutException;
use BigDataCorp\SDK\Middleware\AuthMiddleware;
use BigDataCorp\SDK\Middleware\RateLimitMiddleware;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\MessageFormatter;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class HttpClient
{
    private readonly Client $guzzleClient;

    public function __construct(
        private readonly Configuration $config,
        private readonly AuthMiddleware $authMiddleware,
        private readonly ?RateLimitMiddleware $rateLimitMiddleware = null,
        private readonly LoggerInterface $logger = new NullLogger()
    ) {
        $this->guzzleClient = $this->createGuzzleClient();
    }

    public function get(string $endpoint, array $query = []): array
    {
        return $this->request('GET', $endpoint, [
            'query' => $query,
        ]);
    }

    public function post(string $endpoint, array $data = []): array
    {
        return $this->request('POST', $endpoint, [
            'json' => $data,
        ]);
    }

    public function put(string $endpoint, array $data = []): array
    {
        return $this->request('PUT', $endpoint, [
            'json' => $data,
        ]);
    }

    public function delete(string $endpoint): array
    {
        return $this->request('DELETE', $endpoint);
    }

    public function patch(string $endpoint, array $data = []): array
    {
        return $this->request('PATCH', $endpoint, [
            'json' => $data,
        ]);
    }

    private function request(string $method, string $endpoint, array $options = []): array
    {
        $url = $this->buildUrl($endpoint);

        try {
            $this->logger->debug("Making {$method} request to {$url}", [
                'method' => $method,
                'url' => $url,
                'options' => $this->sanitizeOptionsForLog($options),
            ]);

            $response = $this->guzzleClient->request($method, $url, $options);

            $this->logger->debug('Request completed successfully', [
                'status_code' => $response->getStatusCode(),
                'response_size' => strlen($response->getBody()->getContents()),
            ]);

            return $this->parseResponse($response);
        } catch (ConnectException $e) {
            $this->logger->error('Network connection failed', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            throw new NetworkException(
                "Failed to connect to BigData Corp API: {$e->getMessage()}",
                0,
                $e
            );
        } catch (RequestException $e) {
            $this->logger->error('HTTP request failed', [
                'endpoint' => $endpoint,
                'status_code' => $e->getCode(),
                'error' => $e->getMessage(),
            ]);

            if ($e->hasResponse()) {
                $response = $e->getResponse();
                if ($response !== null) {
                    $statusCode = $response->getStatusCode();
                    $responseBody = $response->getBody()->getContents();

                    throw new ApiException(
                        $this->createErrorMessage($statusCode, $responseBody),
                        $statusCode,
                        $e,
                        context: ['endpoint' => $endpoint],
                        httpStatusCode: $statusCode,
                        responseHeaders: $response->getHeaders(),
                        responseBody: $responseBody
                    );
                }
            }

            if (strpos($e->getMessage(), 'timeout') !== false) {
                throw new TimeoutException(
                    "Request timeout for endpoint: {$endpoint}",
                    408,
                    $e,
                    timeoutSeconds: $this->config->timeout
                );
            }

            throw new NetworkException(
                "Request failed: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    private function createGuzzleClient(): Client
    {
        $stack = HandlerStack::create();

        $stack->push($this->authMiddleware);

        if ($this->rateLimitMiddleware !== null) {
            $stack->push($this->rateLimitMiddleware);
        }

        $stack->push($this->createRetryMiddleware());

        $stack->push(Middleware::log(
            $this->logger,
            new MessageFormatter('{method} {uri} - {code} {phrase}')
        ));

        return new Client([
            'handler' => $stack,
            'base_uri' => $this->config->baseUrl,
            'timeout' => $this->config->timeout,
            'connect_timeout' => $this->config->connectTimeout,
            'verify' => $this->config->verifySSL,
            'headers' => array_merge([
                'User-Agent' => $this->config->getUserAgent(),
            ], $this->config->headers),
        ]);
    }

    private function createRetryMiddleware(): callable
    {
        return Middleware::retry(
            function (int $retries, RequestInterface $request, ?ResponseInterface $response, ?\Exception $exception) {
                if ($retries >= $this->config->maxRetries) {
                    return false;
                }

                if ($exception instanceof ConnectException) {
                    return true;
                }

                if ($response !== null) {
                    $statusCode = $response->getStatusCode();

                    return in_array($statusCode, [429, 500, 502, 503, 504], true);
                }

                return false;
            },
            function (int $retries) {
                return min(1000 * (2 ** $retries), 30000) + random_int(0, 1000);
            }
        );
    }

    private function buildUrl(string $endpoint): string
    {
        return ltrim($endpoint, '/');
    }

    private function parseResponse(ResponseInterface $response): array
    {
        $body = $response->getBody()->getContents();

        if (empty($body)) {
            return [];
        }

        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException(
                'Failed to decode JSON response: ' . json_last_error_msg(),
                $response->getStatusCode(),
                context: ['response_body' => $body]
            );
        }

        if (!is_array($decoded)) {
            throw new ApiException(
                'Expected JSON array response',
                $response->getStatusCode(),
                context: ['response_body' => $body]
            );
        }

        return $decoded;
    }

    private function createErrorMessage(int $statusCode, string $responseBody): string
    {
        $decoded = json_decode($responseBody, true);

        if (is_array($decoded) && isset($decoded['error'])) {
            return $decoded['error'];
        }

        return match ($statusCode) {
            400 => 'Bad Request: Invalid request parameters',
            401 => 'Unauthorized: Invalid or missing authentication credentials',
            403 => 'Forbidden: Access denied to the requested resource',
            404 => 'Not Found: The requested resource was not found',
            429 => 'Too Many Requests: Rate limit exceeded',
            500 => 'Internal Server Error: A server error occurred',
            502 => 'Bad Gateway: Invalid response from upstream server',
            503 => 'Service Unavailable: Service temporarily unavailable',
            504 => 'Gateway Timeout: Request timeout from upstream server',
            default => "HTTP {$statusCode}: Request failed"
        };
    }

    private function sanitizeOptionsForLog(array $options): array
    {
        $sanitized = $options;

        if (isset($sanitized['json'])) {
            $sanitized['json'] = '[REDACTED]';
        }

        if (isset($sanitized['headers'])) {
            $sensitiveHeaders = ['authorization', 'accesstoken', 'tokenid'];

            foreach ($sensitiveHeaders as $header) {
                if (isset($sanitized['headers'][$header])) {
                    $sanitized['headers'][$header] = '[REDACTED]';
                }
            }
        }

        return $sanitized;
    }
}
