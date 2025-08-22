<?php

use BigDataCorp\SDK\Client\BigDataCorpClient;
use BigDataCorp\SDK\Endpoints\EmpresasEndpoint;
use BigDataCorp\SDK\Endpoints\PessoasEndpoint;
use BigDataCorp\SDK\Endpoints\ViewsEndpoint;

test('client can be created with configuration', function () {
    $client = new BigDataCorpClient([
        'access_token' => 'test-token',
        'token_id' => 'test-id',
        'base_url' => 'https://api.test.example.com',
        'timeout' => 30,
    ]);

    expect($client)->toBeInstanceOf(BigDataCorpClient::class);

    $config = $client->getConfiguration();
    expect($config->baseUrl)->toBe('https://api.test.example.com');
    expect($config->timeout)->toBe(30);
});

test('client provides access to endpoints', function () {
    $client = createMockClient();

    expect($client->pessoas())->toBeInstanceOf(PessoasEndpoint::class);
    expect($client->empresas())->toBeInstanceOf(EmpresasEndpoint::class);
    expect($client->views())->toBeInstanceOf(ViewsEndpoint::class);
});

test('client can be created from environment', function () {
    $_ENV['BIGDATA_ACCESS_TOKEN'] = 'env-token';
    $_ENV['BIGDATA_TOKEN_ID'] = 'env-id';

    $client = BigDataCorpClient::fromEnvironment();

    expect($client)->toBeInstanceOf(BigDataCorpClient::class);

    unset($_ENV['BIGDATA_ACCESS_TOKEN'], $_ENV['BIGDATA_TOKEN_ID']);
});

test('client static factory method works', function () {
    $client = BigDataCorpClient::create([
        'access_token' => 'test-token',
        'token_id' => 'test-id',
    ]);

    expect($client)->toBeInstanceOf(BigDataCorpClient::class);
});

test('client requires authentication configuration', function () {
    expect(fn () => new BigDataCorpClient([
        'base_url' => 'https://api.test.example.com',
    ]))->toThrow(InvalidArgumentException::class, 'Authentication configuration is required');
});

test('client handles short configuration syntax', function () {
    $client = new BigDataCorpClient([
        'access_token' => 'test-token',
        'token_id' => 'test-id',
    ]);

    $config = $client->getConfiguration();
    expect($config->auth->accessToken)->toBe('test-token');
    expect($config->auth->tokenId)->toBe('test-id');
});
