<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

class TokensEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'tokens';

    public function refresh(): array
    {
        $this->logger->info('Refreshing authentication tokens');

        return $this->httpClient->post(self::ENDPOINT . '/refresh');
    }

    public function validate(string $token): array
    {
        return $this->httpClient->post(self::ENDPOINT . '/validate', [
            'token' => $token,
        ]);
    }

    public function getUsage(): array
    {
        return $this->httpClient->get(self::ENDPOINT . '/usage');
    }

    public function revoke(string $tokenId): bool
    {
        $this->logger->info('Revoking token', ['token_id' => $tokenId]);

        $response = $this->httpClient->post(self::ENDPOINT . '/revoke', [
            'token_id' => $tokenId,
        ]);

        return $response['success'] ?? false;
    }

    public function list(): array
    {
        return $this->httpClient->get(self::ENDPOINT);
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }
}
