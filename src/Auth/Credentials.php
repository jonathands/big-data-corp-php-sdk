<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Auth;

use BigDataCorp\SDK\Exceptions\ValidationException;

readonly class Credentials
{
    public function __construct(
        private string $accessToken,
        private string $tokenId,
        private ?\DateTimeImmutable $expiresAt = null
    ) {
        $this->validate();
    }

    public function __toString(): string
    {
        return sprintf(
            'Credentials(token_id=%s, expires_at=%s)',
            substr($this->tokenId, 0, 8) . '...',
            $this->expiresAt?->format('c') ?? 'never'
        );
    }

    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    public function getTokenId(): string
    {
        return $this->tokenId;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isExpired(?\DateTimeInterface $now = null): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        $now = $now ?? new \DateTimeImmutable();

        return $now >= $this->expiresAt;
    }

    public function isValid(): bool
    {
        return !empty($this->accessToken) && !empty($this->tokenId) && !$this->isExpired();
    }

    public function willExpireSoon(int $thresholdSeconds = 300, ?\DateTimeInterface $now = null): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        $now = $now ?? new \DateTimeImmutable();
        if ($now instanceof \DateTimeImmutable) {
            $threshold = $now->add(new \DateInterval("PT{$thresholdSeconds}S"));
        } else {
            $threshold = \DateTimeImmutable::createFromInterface($now)->add(new \DateInterval("PT{$thresholdSeconds}S"));
        }

        return $threshold >= $this->expiresAt;
    }

    public function toHeaders(): array
    {
        return [
            'AccessToken' => $this->accessToken,
            'TokenId' => $this->tokenId,
        ];
    }

    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_id' => $this->tokenId,
            'expires_at' => $this->expiresAt?->format('c'),
        ];
    }

    public static function fromArray(array $data): self
    {
        $expiresAt = null;
        if (isset($data['expires_at'])) {
            $expiresAt = new \DateTimeImmutable($data['expires_at']);
        }

        return new self(
            accessToken: $data['access_token'] ?? '',
            tokenId: $data['token_id'] ?? '',
            expiresAt: $expiresAt
        );
    }

    public function withExpiration(\DateTimeInterface $expiresAt): self
    {
        return new self(
            $this->accessToken,
            $this->tokenId,
            \DateTimeImmutable::createFromInterface($expiresAt)
        );
    }

    private function validate(): void
    {
        if (empty($this->accessToken)) {
            throw new ValidationException('Access token cannot be empty');
        }

        if (empty($this->tokenId)) {
            throw new ValidationException('Token ID cannot be empty');
        }
    }
}
