# IP Address Management API

A RESTful API built with Symfony 6 and PHP 8.4 that manages IP address information. The API integrates with ipstack.com to fetch IP data and implements a caching and blacklisting system.

## Features

- ✅ IP information retrieval with caching (1-day cache)
- ✅ IP deletion from database
- ✅ Blacklist management (add/remove IPs)
- ✅ Bulk operations for IPs and blacklist
- ✅ Comprehensive test coverage (PHPUnit)
- ✅ OpenAPI/Swagger documentation
- ✅ Docker-based development environment

## Getting Started

### Prerequisites

- Docker and Docker Compose installed
- Git (for cloning the repository)

### Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/vaitulionispijus/junior-php-2025.git
   cd junior-php-2025
   ```

2. **Start Docker containers:**
   ```bash
   docker compose up -d
   ```

3. **Install dependencies:**
   ```bash
   docker compose exec php composer install
   ```

4. **Configure environment:**
   Create a `.env` file (or copy from `.env.example`) and set:
   ```env
   IPSTACK_API_KEY=your_ipstack_api_key_here
   DATABASE_URL=mysql://symfony:symfony@db:3306/symfony
   ```

5. **Run database migrations:**
   ```bash
   docker compose exec php bin/console doctrine:migrations:migrate
   ```

6. **Access the API documentation:**
   Open http://localhost:8080/api/doc in your browser

## API Endpoints

### IP Management

- `GET /api/ip/{ip}` - Retrieve IP information
- `DELETE /api/ip/{ip}` - Delete IP from database
- `DELETE /api/ip/bulk` - Bulk delete IPs (POST with JSON body: `{"ips": ["8.8.8.8", "1.1.1.1"]}`)

### Blacklist Management

- `POST /api/blacklist/{ip}` - Add IP to blacklist
- `DELETE /api/blacklist/{ip}` - Remove IP from blacklist
- `POST /api/blacklist/bulk` - Bulk add IPs to blacklist
- `DELETE /api/blacklist/bulk` - Bulk remove IPs from blacklist

All endpoints are documented with OpenAPI annotations and available at `/api/doc`.

## Running Tests

The project includes comprehensive test coverage using PHPUnit 12.4.

### Run all tests:
```bash
docker exec -it junior-php-2025-php-1 vendor/bin/phpunit
```

### Run specific test suite:
```bash
docker exec -it junior-php-2025-php-1 vendor/bin/phpunit tests/Service/
```

### Run with coverage:
```bash
docker exec -it junior-php-2025-php-1 vendor/bin/phpunit --coverage-html coverage
```

### Test Coverage

- **Service Tests**: 
  - `IpInfoServiceTest.php` - IP information service (14 tests)
  - `IpBlacklistServiceTest.php` - Blacklist management service (6 tests)
- **Total**: 20 tests, 93+ assertions

## Design Decisions

### Architecture

1. **Service Layer Separation**
   - `IpInfoService`: Handles IP information retrieval, caching, and deletion
   - `IpBlacklistService`: Dedicated service for blacklist management
   - Separation of concerns allows for better maintainability and testability

2. **Caching Strategy**
   - 1-day cache for IP data to reduce external API calls
   - Cache validation based on `updatedAt` timestamp
   - Automatic refresh when data is older than 24 hours

3. **Database Design**
   - `IpAddress` entity: Stores IP address and fetched data (JSON)
   - `BlacklistedIp` entity: Separate entity with OneToOne relationship to `IpAddress`
   - Clear separation between IP data and blacklist status
   - Cascade delete: Removing IP address removes associated blacklist entry

4. **Error Handling**
   - Custom exceptions with descriptive messages
   - HTTP status codes: 400 (Bad Request), 404 (Not Found)
   - Consistent JSON error responses

5. **API Design**
   - RESTful principles: Proper HTTP methods (GET, POST, DELETE)
   - Bulk operations for efficiency
   - OpenAPI/Swagger documentation for all endpoints
   - JSON request/response format

6. **Testing Strategy**
   - Unit tests for services using mocks
   - Comprehensive coverage of edge cases
   - Tests for error scenarios
   - Mocked external API calls to avoid dependencies

### Technology Choices

- **Symfony 6.4**: Modern PHP framework with excellent tooling
- **Doctrine ORM**: Database abstraction and entity management
- **Symfony HTTP Client**: For external API calls (ipstack.com)
- **PHPUnit 12.4**: Latest testing framework
- **Docker**: Containerized development environment
- **MySQL 8**: Relational database for data persistence

### Code Organization

```
src/
├── Controller/          # API endpoints
│   ├── IpController.php
│   └── BlacklistController.php
├── Service/            # Business logic
│   ├── IpInfoService.php
│   └── IpBlacklistService.php
├── Entity/             # Database entities
│   ├── IpAddress.php
│   └── BlacklistedIp.php
└── Repository/         # Data access layer
    ├── IpAddressRepository.php
    └── BlacklistedIpRepository.php

tests/
└── Service/            # Unit tests
    ├── IpInfoServiceTest.php
    └── IpBlacklistServiceTest.php
```

## Environment Variables

Required environment variables:

- `IPSTACK_API_KEY`: Your ipstack.com API key
- `DATABASE_URL`: MySQL connection string
- `APP_ENV`: Environment (dev, test, prod)
- `APP_SECRET`: Symfony secret key

## Development

### Running migrations:
```bash
docker compose exec php bin/console doctrine:migrations:migrate
```

### Creating new migration:
```bash
docker compose exec php bin/console make:migration
```

### Clearing cache:
```bash
docker compose exec php bin/console cache:clear
```

## Project Structure

- `config/` - Symfony configuration files
- `migrations/` - Database migration files
- `public/` - Web server entry point
- `src/` - Application source code
- `tests/` - Test files
- `docker-compose.yml` - Docker configuration

## License

Proprietary - Assignment project

## Author

Junior PHP Developer Assignment
