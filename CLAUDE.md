# BigData Corp PHP SDK

## Project Overview
A modern PHP 8 SDK for the BigData Corp platform API, providing a clean, type-safe interface for authentication, data querying, and platform integration.

## Key Features
- JWT token-based authentication with automatic rotation
- Rate limiting compliance (5,000 queries per 5 minutes)
- Type-safe API responses with DTOs
- Comprehensive error handling
- Built-in retry mechanisms
- PSR-4 autoloading and PSR-12 coding standards
- Full test coverage with Pest

## API Documentation
Base URL: `https://plataforma.bigdatacorp.com.br`
Documentation: https://docs.bigdatacorp.com.br/plataforma/reference/autenticacao-e-seguranca

## Authentication Requirements
- AccessToken: JWT token for API access
- TokenId: Token identifier
- Daily token rotation recommended
- Backend-only usage (never expose in frontend)

## Rate Limiting
- Maximum: 5,000 queries per 5 minutes per IP
- Must distribute queries evenly
- HTTP 429 error when exceeded

## Development Commands

### Setup
```bash
composer install
```

### Testing
```bash
composer test           # Run all tests
composer test:unit      # Run unit tests only
composer test:coverage  # Run tests with coverage
```

### Code Quality
```bash
composer lint          # Check code style
composer lint:fix      # Fix code style issues
composer analyze       # Run static analysis
```

### Build
```bash
composer validate      # Validate composer.json
composer check         # Run all quality checks
```

## Project Structure
```
src/
├── Auth/              # Authentication management
├── Client/            # HTTP client and configuration
├── Endpoints/         # API endpoint implementations
├── Exceptions/        # Custom exceptions
├── Models/            # Data models and DTOs
└── Utils/             # Utilities and helpers

tests/
├── Unit/              # Unit tests
├── Integration/       # Integration tests
└── Fixtures/          # Test data and fixtures
```

## Usage Example
```php
use BigDataCorp\SDK\BigDataCorpClient;

$client = new BigDataCorpClient([
    'access_token' => 'your-access-token',
    'token_id' => 'your-token-id',
    'base_url' => 'https://plataforma.bigdatacorp.com.br'
]);

$result = $client->pessoas()->search([
    'q' => 'doc{12345678901}',
    'Datasets' => 'basic_data'
]);
```