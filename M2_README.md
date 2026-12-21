# Tests

Run all commands from the JejakSarawak project root.

## PHP syntax

```bash
find . -path './.git' -prune -o -name '*.php' -type f -print0 | xargs -0 -n1 php -l
```

## Validation

```bash
php tests/validation_test.php
```

## Database

```bash
php tests/test_connection.php
php tests/test_prepared_statement.php
php tests/test_products.php
php tests/test_transaction.php
```

## HTTP integration

Start Apache and MariaDB first.

```bash
BASE="http://localhost/JejakSarawak" bash tests/http_flow_test.sh
```

Adjust the database configuration and environment variables if required.

Run database-changing tests only against a test database.
Failed tests must return non-zero exit codes.
