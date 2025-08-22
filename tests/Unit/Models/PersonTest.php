<?php

use BigDataCorp\SDK\Models\DTO\Person;

test('person can be created from array data', function () {
    $data = [
        'cpf' => '11144477735',
        'name' => 'João da Silva',
        'birth_date' => '1985-03-15',
        'gender' => 'M',
        'mother_name' => 'Maria da Silva',
    ];

    $person = Person::fromArray($data);

    expect($person->getCpf())->toBe('11144477735');
    expect($person->getName())->toBe('João da Silva');
    expect($person->getBirthDate())->toBe('1985-03-15');
    expect($person->getGender())->toBe('M');
    expect($person->getMotherName())->toBe('Maria da Silva');
});

test('person formats cpf correctly', function () {
    $person = Person::fromArray(['cpf' => '11144477735']);

    expect($person->getFormattedCpf())->toBe('111.444.777-35');
});

test('person handles missing cpf gracefully', function () {
    $person = Person::fromArray(['name' => 'João']);

    expect($person->getCpf())->toBeNull();
    expect($person->getFormattedCpf())->toBeNull();
});

test('person calculates age correctly', function () {
    $birthDate = (new DateTime('-30 years'))->format('Y-m-d');
    $person = Person::fromArray(['birth_date' => $birthDate]);

    $age = $person->getAge();

    expect($age)->toBe(30);
});

test('person handles invalid birth date', function () {
    $person = Person::fromArray(['birth_date' => 'invalid-date']);

    expect($person->getBirthDateAsDateTime())->toBeNull();
    expect($person->getAge())->toBeNull();
});

test('person handles missing birth date', function () {
    $person = Person::fromArray(['name' => 'João']);

    expect($person->getBirthDate())->toBeNull();
    expect($person->getBirthDateAsDateTime())->toBeNull();
    expect($person->getAge())->toBeNull();
});

test('person handles arrays correctly', function () {
    $data = [
        'addresses' => [
            ['street' => 'Rua A', 'city' => 'São Paulo'],
            ['street' => 'Rua B', 'city' => 'Rio de Janeiro'],
        ],
        'phones' => ['11999999999', '11888888888'],
        'emails' => ['joao@example.com'],
    ];

    $person = Person::fromArray($data);

    expect($person->hasAddresses())->toBeTrue();
    expect($person->hasPhones())->toBeTrue();
    expect($person->hasEmails())->toBeTrue();
    expect($person->hasVehicles())->toBeFalse();

    expect($person->getAddresses())->toHaveCount(2);
    expect($person->getPhones())->toHaveCount(2);
    expect($person->getEmails())->toHaveCount(1);
    expect($person->getVehicles())->toBeEmpty();
});

test('person handles portuguese field names', function () {
    $data = [
        'nome' => 'João da Silva',
        'data_nascimento' => '1985-03-15',
        'sexo' => 'M',
        'nome_mae' => 'Maria da Silva',
        'enderecos' => [['rua' => 'Rua A']],
        'telefones' => ['11999999999'],
    ];

    $person = Person::fromArray($data);

    expect($person->getName())->toBe('João da Silva');
    expect($person->getBirthDate())->toBe('1985-03-15');
    expect($person->getGender())->toBe('M');
    expect($person->getMotherName())->toBe('Maria da Silva');
    expect($person->getAddresses())->toHaveCount(1);
    expect($person->getPhones())->toHaveCount(1);
});

test('person converts to array correctly', function () {
    $originalData = [
        'cpf' => '11144477735',
        'name' => 'João da Silva',
        'birth_date' => '1985-03-15',
        'addresses' => [['street' => 'Rua A']],
        'phones' => ['11999999999'],
    ];

    $person = Person::fromArray($originalData);
    $array = $person->toArray();

    expect($array['cpf'])->toBe('11144477735');
    expect($array['name'])->toBe('João da Silva');
    expect($array['birth_date'])->toBe('1985-03-15');
    expect($array['addresses'])->toHaveCount(1);
    expect($array['phones'])->toHaveCount(1);
});

test('person string representation is informative', function () {
    $person = Person::fromArray([
        'cpf' => '11144477735',
        'name' => 'João da Silva',
        'birth_date' => '1985-03-15',
    ]);

    $string = (string) $person;

    expect($string)->toContain('João da Silva');
    expect($string)->toContain('CPF: 111.444.777-35');
    expect($string)->toContain('Born: 1985-03-15');
});

test('person preserves raw data', function () {
    $originalData = [
        'cpf' => '11144477735',
        'custom_field' => 'custom_value',
        'nested' => ['data' => 'value'],
    ];

    $person = Person::fromArray($originalData);

    expect($person->getRawData())->toBe($originalData);
});
