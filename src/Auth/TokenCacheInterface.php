<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Auth;

interface TokenCacheInterface
{
    public function store(string $key, Credentials $credentials): void;

    public function retrieve(string $key): ?Credentials;

    public function invalidate(string $key): void;

    public function clear(): void;

    public function has(string $key): bool;

    public function getTtl(string $key): ?int;
}
