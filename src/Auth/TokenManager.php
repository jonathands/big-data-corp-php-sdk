<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Auth;

use BigDataCorp\SDK\Exceptions\AuthenticationException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class TokenManager
{
    public function __construct(
        private readonly ?string $jwtSecret = null
    ) {}

    public function validateToken(string $token): bool
    {
        try {
            if ($this->jwtSecret !== null) {
                JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            }

            $payload = $this->decodeTokenPayload($token);

            return isset($payload['exp']) && $payload['exp'] > time();
        } catch (\Throwable) {
            return false;
        }
    }

    public function getTokenExpiration(string $token): ?\DateTimeImmutable
    {
        try {
            $payload = $this->decodeTokenPayload($token);

            if (!isset($payload['exp'])) {
                return null;
            }

            return new \DateTimeImmutable('@' . $payload['exp']);
        } catch (\Throwable) {
            return null;
        }
    }

    public function shouldRefresh(Credentials $credentials, int $thresholdSeconds = 300): bool
    {
        if (!$credentials->isValid()) {
            return true;
        }

        return $credentials->willExpireSoon($thresholdSeconds);
    }

    public function extractTokenInfo(string $token): array
    {
        try {
            return $this->decodeTokenPayload($token);
        } catch (\Throwable $e) {
            throw new AuthenticationException(
                'Failed to extract token information: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function createCredentialsFromToken(string $accessToken, string $tokenId): Credentials
    {
        $expiresAt = $this->getTokenExpiration($accessToken);

        return new Credentials($accessToken, $tokenId, $expiresAt);
    }

    private function decodeTokenPayload(string $token): array
    {
        try {
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                throw new AuthenticationException('Invalid JWT token format');
            }

            $payload = base64_decode($this->base64UrlDecode($parts[1]));

            if ($payload === false) {
                throw new AuthenticationException('Failed to decode JWT payload');
            }

            $decoded = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

            if (!is_array($decoded)) {
                throw new AuthenticationException('Invalid JWT payload format');
            }

            return $decoded;
        } catch (\JsonException $e) {
            throw new AuthenticationException('Failed to parse JWT payload', previous: $e);
        }
    }

    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
