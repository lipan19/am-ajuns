# Testing Guide - Am Ajuns

## Overview

This project uses PHPUnit for backend testing with a comprehensive test suite covering all API endpoints. All tests are configured to run in an isolated test environment with a separate test database.

## Test Environment Setup

### Test Database Configuration

The test environment uses a separate PostgreSQL database (`amajuns_test`) to ensure tests don't interfere with development data.

**Configuration Files:**
- `backend/phpunit.dist.xml` - PHPUnit configuration
- Test database URL is configured in phpunit.dist.xml as an environment variable

### PHPUnit Configuration

```xml
<!-- backend/phpunit.dist.xml -->
<php>
    <server name="APP_ENV" value="test" force="true" />
    <server name="KERNEL_CLASS" value="App\Kernel" />
    <env name="DATABASE_URL" value="postgresql://postgres:postgres@database:5432/amajuns_test?serverVersion=17&amp;charset=utf8" />
</php>
```

## Running Tests

### Reset Test Database (Recommended Before Running Tests)

```bash
cd /Users/daniel/sites/am-ajuns
lando symfony doctrine:database:drop --force --if-exists --env=test
lando symfony doctrine:database:create --env=test
lando symfony doctrine:migrations:migrate --no-interaction --env=test
```

### Run All Tests

```bash
cd /Users/daniel/sites/am-ajuns/backend
lando php vendor/bin/phpunit --testdox
```

### Run Specific Test File

```bash
cd /Users/daniel/sites/am-ajuns/backend
lando php vendor/bin/phpunit tests/Controller/Auth/AuthControllerTest.php --testdox
```

### Run Specific Test Method

```bash
cd /Users/daniel/sites/am-ajuns/backend
lando php vendor/bin/phpunit tests/Controller/Auth/AuthControllerTest.php::testLoginSuccess --testdox
```

### Run Tests with Coverage (if configured)

```bash
cd /Users/daniel/sites/am-ajuns/backend
lando php vendor/bin/phpunit --coverage-html coverage/
```

## Test Structure

```
backend/tests/
├── bootstrap.php                           # Test bootstrap file
└── Controller/
    └── Auth/
        ├── AuthControllerTest.php          # Login, Register, /me endpoints (11 tests)
        ├── ForgotPasswordTest.php          # Password reset request (5 tests)
        ├── ValidateResetTokenTest.php      # Token validation (4 tests)
        └── ResetPasswordTest.php           # Password reset execution (7 tests)
```

## Current Test Coverage

### Auth Controller Tests (11 tests)
- ✅ Register success
- ✅ Register with duplicate email
- ✅ Register with invalid data
- ✅ Login success
- ✅ Login with invalid credentials
- ✅ Login with nonexistent user
- ✅ Login with inactive user
- ✅ Get me with valid token
- ✅ Get me without token
- ✅ Get me with invalid token
- ✅ Logout

### Forgot Password Tests (5 tests)
- ✅ Forgot password with valid email
- ✅ Forgot password with non-existent email (security test)
- ✅ Forgot password with invalid email
- ✅ Forgot password with missing email
- ✅ Forgot password replaces old tokens

### Reset Password Tests (7 tests)
- ✅ Reset password with valid token
- ✅ Reset password with invalid token
- ✅ Reset password with expired token (30-minute expiration)
- ✅ Reset password with short password
- ✅ Reset password with missing password
- ✅ Reset password with missing token
- ✅ Reset password token can only be used once

### Validate Reset Token Tests (4 tests)
- ✅ Validate valid token
- ✅ Validate invalid token
- ✅ Validate expired token
- ✅ Validate missing token

**Total: 27 tests, 106 assertions**

## Writing New Tests

### Test Class Template

```php
<?php

namespace App\Tests\Controller\YourModule;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class YourControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testYourFeature(): void
    {
        // IMPORTANT: Always create client with test environment
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        
        // Use unique emails/identifiers to avoid conflicts
        $email = 'test-' . uniqid() . '@example.com';
        
        $client->request('POST', '/api/your-endpoint', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
            'field' => 'value',
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }
}
```

### Key Testing Principles

#### 1. **Always Use Test Environment**
```php
$client = static::createClient(['environment' => 'test', 'debug' => false]);
```

#### 2. **Use Unique Identifiers**
To prevent test conflicts and ensure test isolation:
```php
$email = 'test-' . uniqid() . '@example.com';
$username = 'user-' . uniqid();
```

#### 3. **Clean Up After Tests**
When creating entities that need cleanup:
```php
private function cleanupTestUser(User $user): void
{
    $this->entityManager->clear();
    $managedUser = $this->entityManager->find(User::class, $user->getId());
    
    if ($managedUser) {
        // Remove associated entities first
        $this->entityManager->remove($managedUser);
        $this->entityManager->flush();
    }
}
```

#### 4. **Test Both Success and Failure Cases**
```php
public function testSuccess(): void { /* ... */ }
public function testWithInvalidData(): void { /* ... */ }
public function testWithMissingData(): void { /* ... */ }
public function testUnauthorized(): void { /* ... */ }
```

#### 5. **Use Descriptive Test Names**
```php
public function testLoginWithInvalidCredentials(): void  // ✅ Good
public function testLogin2(): void                       // ❌ Bad
```

## Common Testing Patterns

### Testing API Endpoints

```php
public function testApiEndpoint(): void
{
    $client = static::createClient(['environment' => 'test', 'debug' => false]);
    
    $client->request('POST', '/api/endpoint', [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,  // If authentication needed
    ], json_encode([
        'field' => 'value',
    ]));

    $this->assertResponseStatusCodeSame(200);
    
    $response = json_decode($client->getResponse()->getContent(), true);
    $this->assertTrue($response['success']);
    $this->assertArrayHasKey('data', $response);
}
```

### Testing with Authentication

```php
public function testProtectedEndpoint(): void
{
    $client = static::createClient(['environment' => 'test', 'debug' => false]);
    
    // First, register and get token
    $client->request('POST', '/api/auth/register', [], [], [
        'CONTENT_TYPE' => 'application/json',
    ], json_encode([
        'email' => 'test-' . uniqid() . '@example.com',
        'password' => 'SecurePass123!',
        // ... other fields
    ]));
    
    $registerResponse = json_decode($client->getResponse()->getContent(), true);
    $token = $registerResponse['token'];
    
    // Now test the protected endpoint
    $client->request('GET', '/api/protected-endpoint', [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);
    
    $this->assertResponseIsSuccessful();
}
```

### Testing Validation Errors

```php
public function testValidationError(): void
{
    $client = static::createClient(['environment' => 'test', 'debug' => false]);
    
    $client->request('POST', '/api/endpoint', [], [], [
        'CONTENT_TYPE' => 'application/json',
    ], json_encode([
        'email' => 'invalid-email',  // Invalid format
        'password' => 'short',       // Too short
    ]));
    
    $this->assertResponseStatusCodeSame(400);
    
    $response = json_decode($client->getResponse()->getContent(), true);
    $this->assertFalse($response['success']);
    $this->assertArrayHasKey('errors', $response);
}
```

## Troubleshooting

### Issue: Tests fail with "framework.test config is not set to true"

**Solution:** Ensure all `createClient()` calls include environment configuration:
```php
$client = static::createClient(['environment' => 'test', 'debug' => false]);
```

### Issue: Database constraint violations (duplicate emails, etc.)

**Solution:** Use unique identifiers in tests:
```php
$email = 'test-' . uniqid() . '@example.com';
```

### Issue: Tests fail with "Detached entity" errors

**Solution:** Refresh entity manager and get managed entities:
```php
$this->entityManager->clear();
$managedEntity = $this->entityManager->find(Entity::class, $entity->getId());
```

### Issue: Test database is out of sync

**Solution:** Reset the test database:
```bash
lando symfony doctrine:database:drop --force --if-exists --env=test
lando symfony doctrine:database:create --env=test
lando symfony doctrine:migrations:migrate --no-interaction --env=test
```

### Issue: Tests are slow

**Causes:**
- Database not using transactions
- Too many database operations
- Not using test fixtures

**Solutions:**
- Consider using database transactions for faster tests
- Use fixtures for common test data
- Run specific test files instead of full suite during development

## Best Practices

### ✅ DO:
- Always reset test database before running full test suite
- Use unique identifiers (uniqid()) for test data
- Test both success and failure cases
- Use descriptive test method names
- Clean up test data when necessary
- Use proper assertions (`assertResponseStatusCodeSame`, `assertArrayHasKey`, etc.)
- Test security features (authorization, validation, etc.)

### ❌ DON'T:
- Use hardcoded emails/usernames that might conflict
- Skip test environment configuration in `createClient()`
- Rely on execution order between tests
- Test multiple features in a single test method
- Commit commented-out tests
- Use `sleep()` or arbitrary delays

## Continuous Integration

### GitHub Actions Example (Future)

```yaml
# .github/workflows/tests.yml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    services:
      postgres:
        image: postgres:17
        env:
          POSTGRES_PASSWORD: postgres
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
    
    steps:
      - uses: actions/checkout@v2
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          
      - name: Install Dependencies
        run: cd backend && composer install
        
      - name: Setup Database
        run: |
          cd backend
          php bin/console doctrine:database:create --env=test
          php bin/console doctrine:migrations:migrate --no-interaction --env=test
          
      - name: Run Tests
        run: cd backend && vendor/bin/phpunit
```

## Test Maintenance

### When Adding New Features:
1. Write tests for new endpoints
2. Test both happy path and error cases
3. Update this documentation if new patterns are introduced
4. Ensure all tests pass before committing

### When Refactoring:
1. Run full test suite before refactoring
2. Keep tests passing during refactoring
3. Update tests if API contracts change
4. Run tests again after refactoring

### Regular Maintenance:
- Review and update tests when requirements change
- Remove obsolete tests
- Keep test database schema in sync with main schema
- Monitor test execution time and optimize if needed

## Additional Resources

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [Symfony Testing Documentation](https://symfony.com/doc/current/testing.html)
- [Doctrine Testing Best Practices](https://www.doctrine-project.org/projects/doctrine-orm/en/latest/reference/testing.html)

---

**Last Updated:** November 20, 2024  
**Test Suite Status:** ✅ All 27 tests passing (106 assertions)

