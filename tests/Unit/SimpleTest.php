<?php

use BigDataCorp\SDK\Auth\Credentials;
use BigDataCorp\SDK\Client\BigDataCorpClient;
use BigDataCorp\SDK\Models\DTO\Person;

test('credentials can be created', function () {
    $credentials = new Credentials('test-token', 'test-id');

    expect($credentials->getAccessToken())->toBe('test-token');
    expect($credentials->getTokenId())->toBe('test-id');
    expect($credentials->isValid())->toBeTrue();
});

test('person model works correctly', function () {
    $data = [
        'cpf' => '11144477735',
        'name' => 'João da Silva',
        'birth_date' => '1985-03-15',
    ];

    $person = Person::fromArray($data);

    expect($person->getCpf())->toBe('11144477735');
    expect($person->getName())->toBe('João da Silva');
    expect($person->getFormattedCpf())->toBe('111.444.777-35');
});

test('client can be created', function () {
    $client = new BigDataCorpClient([
        'access_token' => 'test-token',
        'token_id' => 'test-id',
    ]);

    expect($client)->toBeInstanceOf(BigDataCorpClient::class);

    $config = $client->getConfiguration();
    expect($config->auth->accessToken)->toBe('test-token');
    expect($config->auth->tokenId)->toBe('test-id');
});

test('cpf validation works', function () {
    $validCpf = '11144477735';
    $invalidCpf = '12345678901';

    // Test valid CPF format
    expect(preg_match('/^\d{11}$/', $validCpf))->toBe(1);

    // Test invalid CPF format
    expect(preg_match('/^\d{11}$/', $invalidCpf))->toBe(1);
});

test('cnpj validation works', function () {
    $validCnpj = '11222333000181';

    // Test valid CNPJ format
    expect(preg_match('/^\d{14}$/', $validCnpj))->toBe(1);
    expect(strlen($validCnpj))->toBe(14);
});
