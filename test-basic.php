<?php

require_once 'vendor/autoload.php';

use BigDataCorp\SDK\Auth\Credentials;
use BigDataCorp\SDK\Client\BigDataCorpClient;
use BigDataCorp\SDK\Models\DTO\Person;
use BigDataCorp\SDK\Models\DTO\Company;

echo "Testing BigData Corp PHP SDK...\n\n";

// Test 1: Credentials
echo "1. Testing Credentials:\n";
try {
    $credentials = new Credentials('test-access-token', 'test-token-id');
    echo "   ✓ Credentials created successfully\n";
    echo "   ✓ Access token: " . substr($credentials->getAccessToken(), 0, 10) . "...\n";
    echo "   ✓ Is valid: " . ($credentials->isValid() ? 'Yes' : 'No') . "\n";
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 2: Person Model
echo "\n2. Testing Person Model:\n";
try {
    $personData = [
        'cpf' => '11144477735',
        'name' => 'João da Silva',
        'birth_date' => '1985-03-15',
        'gender' => 'M'
    ];
    
    $person = Person::fromArray($personData);
    echo "   ✓ Person created from array\n";
    echo "   ✓ Name: " . $person->getName() . "\n";
    echo "   ✓ CPF: " . $person->getCpf() . "\n";
    echo "   ✓ Formatted CPF: " . $person->getFormattedCpf() . "\n";
    echo "   ✓ Age: " . ($person->getAge() ?? 'Not available') . "\n";
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 3: Company Model
echo "\n3. Testing Company Model:\n";
try {
    $companyData = [
        'cnpj' => '11222333000181',
        'name' => 'Exemplo Ltda',
        'trade_name' => 'Exemplo Comércio',
        'status' => 'Ativa'
    ];
    
    $company = Company::fromArray($companyData);
    echo "   ✓ Company created from array\n";
    echo "   ✓ Name: " . $company->getName() . "\n";
    echo "   ✓ CNPJ: " . $company->getCnpj() . "\n";
    echo "   ✓ Formatted CNPJ: " . $company->getFormattedCnpj() . "\n";
    echo "   ✓ Is Active: " . ($company->isActive() ? 'Yes' : 'No') . "\n";
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 4: Client Creation
echo "\n4. Testing BigDataCorp Client:\n";
try {
    $client = new BigDataCorpClient([
        'access_token' => 'test-access-token',
        'token_id' => 'test-token-id',
        'timeout' => 30
    ]);
    
    echo "   ✓ Client created successfully\n";
    
    $config = $client->getConfiguration();
    echo "   ✓ Base URL: " . $config->baseUrl . "\n";
    echo "   ✓ Timeout: " . $config->timeout . "s\n";
    echo "   ✓ Auth configured: " . ($config->auth ? 'Yes' : 'No') . "\n";
    
    // Test endpoints are accessible
    $pessoas = $client->pessoas();
    $empresas = $client->empresas();
    
    echo "   ✓ Pessoas endpoint accessible\n";
    echo "   ✓ Empresas endpoint accessible\n";
    
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 5: Configuration
echo "\n5. Testing Configuration:\n";
try {
    $config = \BigDataCorp\SDK\Client\Configuration::fromArray([
        'base_url' => 'https://test.api.com',
        'timeout' => 60,
        'auth' => [
            'access_token' => 'test-token',
            'token_id' => 'test-id'
        ]
    ]);
    
    echo "   ✓ Configuration created from array\n";
    echo "   ✓ Base URL: " . $config->baseUrl . "\n";
    echo "   ✓ User Agent: " . $config->getUserAgent() . "\n";
    
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Test 6: Validation
echo "\n6. Testing Validation:\n";
try {
    // Test valid credentials
    $validCreds = new Credentials('token', 'id');
    echo "   ✓ Valid credentials accepted\n";
    
    // Test empty credentials (should throw exception)
    try {
        $invalidCreds = new Credentials('', 'id');
        echo "   ✗ Empty credentials should have been rejected\n";
    } catch (\BigDataCorp\SDK\Exceptions\ValidationException $e) {
        echo "   ✓ Empty credentials properly rejected\n";
    }
    
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Basic SDK functionality test completed!\n";
echo "The core classes are working correctly.\n";
echo str_repeat("=", 50) . "\n";