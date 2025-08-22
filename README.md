# BigData Corp PHP SDK

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bigdatacorp/php-sdk.svg?style=flat-square)](https://packagist.org/packages/bigdatacorp/php-sdk)
[![Tests](https://img.shields.io/github/actions/workflow/status/bigdatacorp/php-sdk/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/bigdatacorp/php-sdk/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/bigdatacorp/php-sdk.svg?style=flat-square)](https://packagist.org/packages/bigdatacorp/php-sdk)

Official PHP SDK for the BigData Corp platform - providing access to people, companies, and enrichment data APIs with a clean, type-safe interface.

## Features

- 🔐 **Secure Authentication** - JWT token-based authentication with automatic rotation
- 🚀 **Rate Limiting Compliance** - Built-in rate limiting (5,000 queries per 5 minutes)
- 📊 **Complete API Coverage** - All endpoints including people, companies, views, and monitoring
- 🛡️ **Type Safety** - Full type hints and validation for better development experience
- 🔄 **Automatic Retries** - Intelligent retry mechanisms with exponential backoff
- 📈 **Monitoring & Logging** - Comprehensive logging and error tracking
- 🧪 **Fully Tested** - 100% test coverage with Pest PHP
- 🏗️ **Modern PHP 8+** - Built for PHP 8.1+ with modern features

## Installation

Install via Composer:

```bash
composer require bigdatacorp/php-sdk
```

## Quick Start

### Basic Setup

```php
use BigDataCorp\SDK\Client\BigDataCorpClient;

$client = new BigDataCorpClient([
    'access_token' => 'your-access-token',
    'token_id' => 'your-token-id'
]);
```

### Environment Configuration

```php
// Set environment variables
$_ENV['BIGDATA_ACCESS_TOKEN'] = 'your-access-token';
$_ENV['BIGDATA_TOKEN_ID'] = 'your-token-id';

// Create client from environment
$client = BigDataCorpClient::fromEnvironment();
```

### Search for People

```php
// Search by CPF
$person = $client->pessoas()->getByCpf('12345678901', ['basic_data', 'addresses']);

echo $person->getName(); // João da Silva
echo $person->getFormattedCpf(); // 123.456.789-01

// Search by email
$results = $client->pessoas()->getByEmail('joao@example.com');

foreach ($results->getData() as $person) {
    echo $person->getName() . "\n";
}
```

### Search for Companies

```php
// Search by CNPJ
$company = $client->empresas()->getByCnpj('11222333000181', ['basic_data', 'financial_data']);

echo $company->getName(); // Exemplo Ltda
echo $company->getFormattedCnpj(); // 11.222.333/0001-81
echo $company->isActive() ? 'Active' : 'Inactive';

// Search by name
$results = $client->empresas()->getByName('Exemplo');
```

### Advanced Search

```php
// Advanced people search with multiple criteria
$results = $client->pessoas()->searchAdvanced([
    'name' => 'João Silva',
    'datasets' => ['basic_data', 'addresses', 'phones'],
    'limit' => 10
]);

// Advanced company search
$results = $client->empresas()->searchAdvanced([
    'name' => 'Tech Company',
    'status' => 'Ativa',
    'city' => 'São Paulo',
    'datasets' => ['basic_data', 'ownership_structure']
]);
```

## Configuration

### Full Configuration Example

```php
$client = new BigDataCorpClient([
    'access_token' => 'your-access-token',
    'token_id' => 'your-token-id',
    'base_url' => 'https://plataforma.bigdatacorp.com.br',
    'timeout' => 30,
    'connect_timeout' => 10,
    'max_retries' => 3,
    'debug' => false,
    'verify_ssl' => true,
    'auth' => [
        'auto_refresh' => true,
        'cache_driver' => 'file',
        'cache_ttl' => 3600
    ]
]);
```

### Environment Variables

```bash
BIGDATA_ACCESS_TOKEN=your-access-token
BIGDATA_TOKEN_ID=your-token-id
BIGDATA_AUTO_REFRESH=true
BIGDATA_CACHE_DRIVER=file
BIGDATA_CACHE_TTL=3600
```

## Available Endpoints

### People (Pessoas)

```php
$pessoas = $client->pessoas();

// Basic searches
$person = $pessoas->getByCpf('12345678901');
$results = $pessoas->getByEmail('email@example.com');
$results = $pessoas->getByPhone('11999999999');
$results = $pessoas->getByName('João Silva');

// Advanced search
$results = $pessoas->searchAdvanced([
    'cpf' => '12345678901',
    'datasets' => ['basic_data', 'addresses', 'vehicles'],
    'limit' => 10
]);
```

### Companies (Empresas)

```php
$empresas = $client->empresas();

// Basic searches
$company = $empresas->getByCnpj('11222333000181');
$results = $empresas->getByName('Company Name');
$results = $empresas->getByTradeName('Trade Name');

// Get related companies and partners
$related = $empresas->getRelated('11222333000181');
$partners = $empresas->getPartners('11222333000181');
```

### Views

```php
$views = $client->views();

// Create custom view
$view = $views->create([
    'name' => 'lead_enrichment',
    'datasets' => ['basic_data', 'contact_info'],
    'description' => 'Customer lead enrichment view'
]);

// Query using view
$results = $views->query('lead_enrichment', [
    'cpf' => '12345678901'
]);
```

### Monitoring & Health

```php
$monitoring = $client->monitoring();

$health = $monitoring->healthCheck();
$metrics = $monitoring->getMetrics();
$status = $monitoring->getStatus();
```

## Available Datasets

### People Datasets
- `basic_data` - Core personal information
- `registration_data` - Government registration data
- `addresses` - Address history and current location
- `phones` - Phone numbers and validation
- `emails` - Email addresses and validation
- `vehicles` - Vehicle ownership history
- `financial_data` - Financial information
- `legal_processes` - Court cases and legal history
- `professional_data` - Employment history
- `online_presence` - Social media and digital footprint

### Company Datasets
- `basic_data` - Core company information
- `registration_data` - Government registration
- `contact_information` - Contact details
- `addresses` - Company addresses
- `financial_data` - Financial statements
- `legal_processes` - Legal cases and proceedings
- `ownership_structure` - Shareholders and management
- `certifications` - Industry certifications

## Error Handling

```php
use BigDataCorp\SDK\Exceptions\ValidationException;
use BigDataCorp\SDK\Exceptions\RateLimitException;
use BigDataCorp\SDK\Exceptions\AuthenticationException;

try {
    $person = $client->pessoas()->getByCpf('invalid-cpf');
} catch (ValidationException $e) {
    echo "Validation error: " . $e->getMessage();
} catch (RateLimitException $e) {
    echo "Rate limit exceeded. Retry after: " . $e->getRetryAfterSeconds() . " seconds";
} catch (AuthenticationException $e) {
    echo "Authentication failed: " . $e->getMessage();
}
```

## Rate Limiting

The SDK automatically handles BigData Corp's rate limiting (5,000 queries per 5 minutes):

```php
// Rate limiting is handled automatically
// The SDK will wait when necessary or throw RateLimitException

try {
    $results = $client->pessoas()->search(['name' => 'João']);
} catch (RateLimitException $e) {
    // Handle rate limit exceeded
    $waitTime = $e->getRetryAfterSeconds();
    echo "Rate limit exceeded, wait {$waitTime} seconds";
}
```

## Testing

```bash
# Run all tests
composer test

# Run with coverage
composer test:coverage

# Run only unit tests
composer test:unit

# Check code style
composer lint

# Fix code style
composer lint:fix

# Run static analysis
composer analyze

# Run all quality checks
composer check
```

## Development

```bash
# Install dependencies
composer install

# Run tests during development
composer test:unit

# Check code quality
composer check
```

## Framework Integration

### Laravel

Add to your service provider:

```php
public function register()
{
    $this->app->singleton(BigDataCorpClient::class, function ($app) {
        return new BigDataCorpClient([
            'access_token' => config('services.bigdatacorp.access_token'),
            'token_id' => config('services.bigdatacorp.token_id'),
        ]);
    });
}
```

### Symfony

Configure as a service:

```yaml
services:
    BigDataCorp\SDK\Client\BigDataCorpClient:
        arguments:
            $config:
                access_token: '%env(BIGDATA_ACCESS_TOKEN)%'
                token_id: '%env(BIGDATA_TOKEN_ID)%'
```

## License

This SDK is open-sourced software licensed under the [MIT license](LICENSE).

## Support

- 📖 [Documentation](https://docs.bigdatacorp.com.br/sdk/php)
- 🐛 [Issue Tracker](https://github.com/bigdatacorp/php-sdk/issues)
- 📧 [Email Support](mailto:developers@bigdatacorp.com.br)

## Contributing

Please see [CONTRIBUTING.md](CONTRIBUTING.md) for details on how to contribute to this project.

## Security

If you discover any security related issues, please email security@bigdatacorp.com.br instead of using the issue tracker.

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for more information on what has changed recently.