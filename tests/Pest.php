<?php

use BigDataCorp\SDK\Auth\Credentials;
use BigDataCorp\SDK\Client\BigDataCorpClient;
use BigDataCorp\SDK\Tests\TestCase;
use Psr\Http\Message\ResponseInterface;

uses(TestCase::class)->in('Unit', 'Integration');

expect()->extend('toBeValidCpf', function () {
    $cpf = preg_replace('/\D/', '', $this->value);
    if ($cpf === null) {
        $cpf = $this->value;
    }

    return expect($cpf)->toMatch('/^\d{11}$/');
});

expect()->extend('toBeValidCnpj', function () {
    $cnpj = preg_replace('/\D/', '', $this->value);
    if ($cnpj === null) {
        $cnpj = $this->value;
    }

    return expect($cnpj)->toMatch('/^\d{14}$/');
});

expect()->extend('toBeValidEmail', function () {
    return expect(filter_var($this->value, FILTER_VALIDATE_EMAIL))->toBeTruthy();
});

expect()->extend('toHaveHttpStatusCode', function (int $expectedCode) {
    /** @var ResponseInterface $response */
    $response = $this->value;

    return expect($response->getStatusCode())->toBe($expectedCode);
});

expect()->extend('toBeJsonApiResponse', function () {
    /** @var ResponseInterface $response */
    $response = $this->value;
    $contentType = $response->getHeaderLine('Content-Type');

    return expect($contentType)->toContain('application/json');
});

function createMockClient(array $config = []): BigDataCorpClient
{
    return new BigDataCorpClient(array_merge([
        'access_token' => 'test-access-token',
        'token_id' => 'test-token-id',
        'base_url' => 'https://api.test.bigdatacorp.com.br',
    ], $config));
}

function validCpf(): string
{
    return '11144477735'; // Valid CPF for testing
}

function validCnpj(): string
{
    return '11222333000181'; // Valid CNPJ for testing
}

function createValidCredentials(): Credentials
{
    return new Credentials(
        'test-access-token',
        'test-token-id',
        new DateTimeImmutable('+1 hour')
    );
}
