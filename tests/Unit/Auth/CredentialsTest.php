<?php

use BigDataCorp\SDK\Auth\Credentials;
use BigDataCorp\SDK\Exceptions\ValidationException;

test('credentials can be created with valid data', function () {
    $credentials = new Credentials('access-token', 'token-id');

    expect($credentials->getAccessToken())->toBe('access-token');
    expect($credentials->getTokenId())->toBe('token-id');
    expect($credentials->getExpiresAt())->toBeNull();
});

test('credentials can be created with expiration', function () {
    $expiresAt = new DateTimeImmutable('+1 hour');
    $credentials = new Credentials('access-token', 'token-id', $expiresAt);

    expect($credentials->getExpiresAt())->toBe($expiresAt);
    expect($credentials->isExpired())->toBeFalse();
});

test('credentials detects expiration correctly', function () {
    $expiresAt = new DateTimeImmutable('-1 hour');
    $credentials = new Credentials('access-token', 'token-id', $expiresAt);

    expect($credentials->isExpired())->toBeTrue();
    expect($credentials->isValid())->toBeFalse();
});

test('credentials validates required fields', function () {
    expect(fn () => new Credentials('', 'token-id'))
        ->toThrow(ValidationException::class, 'Access token cannot be empty')
    ;

    expect(fn () => new Credentials('access-token', ''))
        ->toThrow(ValidationException::class, 'Token ID cannot be empty')
    ;
});

test('credentials generates correct headers', function () {
    $credentials = new Credentials('access-token', 'token-id');
    $headers = $credentials->toHeaders();

    expect($headers)->toBe([
        'AccessToken' => 'access-token',
        'TokenId' => 'token-id',
    ]);
});

test('credentials detects upcoming expiration', function () {
    $expiresAt = new DateTimeImmutable('+4 minutes');
    $credentials = new Credentials('access-token', 'token-id', $expiresAt);

    expect($credentials->willExpireSoon(300))->toBeTrue(); // 5 minutes threshold
    expect($credentials->willExpireSoon(120))->toBeFalse(); // 2 minutes threshold
});

test('credentials can be serialized and deserialized', function () {
    $expiresAt = new DateTimeImmutable('+1 hour');
    $original = new Credentials('access-token', 'token-id', $expiresAt);

    $array = $original->toArray();
    $restored = Credentials::fromArray($array);

    expect($restored->getAccessToken())->toBe($original->getAccessToken());
    expect($restored->getTokenId())->toBe($original->getTokenId());
    expect($restored->getExpiresAt()?->format('c'))->toBe($original->getExpiresAt()?->format('c'));
});

test('credentials with expiration can be created', function () {
    $credentials = new Credentials('access-token', 'token-id');
    $expiresAt = new DateTimeImmutable('+1 hour');

    $newCredentials = $credentials->withExpiration($expiresAt);

    expect($newCredentials->getAccessToken())->toBe('access-token');
    expect($newCredentials->getTokenId())->toBe('token-id');
    expect($newCredentials->getExpiresAt()?->format('c'))->toBe($expiresAt->format('c'));
});

test('credentials string representation is safe', function () {
    $credentials = new Credentials('very-long-access-token', 'very-long-token-id');
    $string = (string) $credentials;

    expect($string)->toContain('very-lon...');
    expect($string)->not->toContain('very-long-access-token');
    expect($string)->not->toContain('very-long-token-id');
});
