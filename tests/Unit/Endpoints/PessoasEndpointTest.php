<?php

use BigDataCorp\SDK\Client\HttpClient;
use BigDataCorp\SDK\Endpoints\PessoasEndpoint;
use BigDataCorp\SDK\Exceptions\ValidationException;
use BigDataCorp\SDK\Models\DTO\Person;
use BigDataCorp\SDK\Models\Response\PersonSearchResult;
use Mockery as m;

beforeEach(function () {
    $this->httpClient = m::mock(HttpClient::class);
    $this->endpoint = new PessoasEndpoint($this->httpClient);
});

test('pessoas search with valid cpf', function () {
    $responseData = [
        'data' => [
            [
                'cpf' => '11144477735',
                'name' => 'João da Silva',
                'birth_date' => '1985-03-15',
            ],
        ],
    ];

    $this->httpClient
        ->shouldReceive('post')
        ->with('pessoas', [
            'q' => 'doc{11144477735}',
            'Datasets' => 'basic_data',
        ])
        ->once()
        ->andReturn($responseData)
    ;

    $result = $this->endpoint->search(['q' => 'doc{11144477735}'], ['basic_data']);

    expect($result)->toBeInstanceOf(PersonSearchResult::class);
    expect($result->hasData())->toBeTrue();
    expect($result->getCount())->toBe(1);

    $person = $result->getFirst();
    expect($person)->toBeInstanceOf(Person::class);
    expect($person->getCpf())->toBe('11144477735');
    expect($person->getName())->toBe('João da Silva');
});

test('pessoas get by cpf validates cpf format', function () {
    expect(fn () => $this->endpoint->getByCpf('invalid-cpf'))
        ->toThrow(ValidationException::class)
    ;

    expect(fn () => $this->endpoint->getByCpf('123456789'))
        ->toThrow(ValidationException::class, 'CPF must have 11 digits')
    ;

    expect(fn () => $this->endpoint->getByCpf('11111111111'))
        ->toThrow(ValidationException::class, 'Invalid CPF: all digits are the same')
    ;
});

test('pessoas get by valid cpf', function () {
    $responseData = [
        'data' => [
            [
                'cpf' => '11144477735',
                'name' => 'João da Silva',
            ],
        ],
    ];

    $this->httpClient
        ->shouldReceive('post')
        ->with('pessoas', [
            'q' => 'doc{11144477735}',
            'Datasets' => 'basic_data',
        ])
        ->once()
        ->andReturn($responseData)
    ;

    $person = $this->endpoint->getByCpf('111.444.777-35', ['basic_data']);

    expect($person)->toBeInstanceOf(Person::class);
    expect($person->getCpf())->toBe('11144477735');
});

test('pessoas get by cpf throws when not found', function () {
    $responseData = ['data' => []];

    $this->httpClient
        ->shouldReceive('post')
        ->andReturn($responseData)
    ;

    expect(fn () => $this->endpoint->getByCpf('11144477735'))
        ->toThrow(ValidationException::class, 'Person with CPF 111.444.777-35 not found')
    ;
});

test('pessoas search by email validates email format', function () {
    expect(fn () => $this->endpoint->getByEmail('invalid-email'))
        ->toThrow(ValidationException::class, 'Invalid email format')
    ;
});

test('pessoas search by email with valid format', function () {
    $responseData = [
        'data' => [
            [
                'cpf' => '11144477735',
                'name' => 'João da Silva',
                'emails' => ['joao@example.com'],
            ],
        ],
    ];

    $this->httpClient
        ->shouldReceive('post')
        ->with('pessoas', [
            'q' => 'email{joao@example.com}',
            'Datasets' => 'basic_data',
        ])
        ->once()
        ->andReturn($responseData)
    ;

    $result = $this->endpoint->getByEmail('joao@example.com');

    expect($result)->toBeInstanceOf(PersonSearchResult::class);
    expect($result->hasData())->toBeTrue();
});

test('pessoas search validates datasets', function () {
    expect(fn () => $this->endpoint->search(['q' => 'test'], ['invalid_dataset']))
        ->toThrow(ValidationException::class)
    ;
});

test('pessoas search requires criteria', function () {
    expect(fn () => $this->endpoint->search([]))
        ->toThrow(ValidationException::class, 'Search criteria cannot be empty')
    ;
});

test('pessoas advanced search validates criteria', function () {
    $responseData = ['data' => []];

    $this->httpClient
        ->shouldReceive('post')
        ->andReturn($responseData)
    ;

    $result = $this->endpoint->searchAdvanced([
        'cpf' => '11144477735',
        'datasets' => ['basic_data'],
        'limit' => 10,
    ]);

    expect($result)->toBeInstanceOf(PersonSearchResult::class);
});

test('pessoas search by name validates input', function () {
    expect(fn () => $this->endpoint->getByName(''))
        ->toThrow(ValidationException::class, 'Name cannot be empty')
    ;

    expect(fn () => $this->endpoint->getByName('   '))
        ->toThrow(ValidationException::class, 'Name cannot be empty')
    ;
});

test('pessoas search by phone validates format', function () {
    expect(fn () => $this->endpoint->getByPhone('123'))
        ->toThrow(ValidationException::class, 'Phone must have 10 or 11 digits')
    ;

    expect(fn () => $this->endpoint->getByPhone('123456789012'))
        ->toThrow(ValidationException::class, 'Phone must have 10 or 11 digits');
});
