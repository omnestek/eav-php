# eav-php

Entity–attribute–value persistence with PHP and MySQL.

## Requirements

- PHP 8.4 or 8.5 with PDO MySQL
- Composer
- MySQL 8.4

## Quickstart

Run the example from a checkout. Use an empty, disposable MySQL database and an
account with permission to create tables and read and write rows in it.

```sh
composer install
export EAV_TEST_DSN='mysql:host=127.0.0.1;port=3306;dbname=eav_test;charset=utf8mb4'
export EAV_TEST_USER=eav_test
export EAV_TEST_PASSWORD='your-local-test-password'
php examples/quickstart.php
```

The example installs the schema, registers a product type with name and price
attributes, saves an entity, and updates its name while preserving its price.
The resulting JSON contains a name of "Mesa alta" and a price of "29.950000".
Use a fresh database if you want to rerun the example with the same IDs.

## API and storage

Use Schema::install with a PDO connection to install the schema. Pass the same
PdoEavRepository to MetaService and OnticService. Register types and attribute
definitions with MetaService and use OnticService to save, read and partially
update EntityDto objects.

Attribute values support MySQL INT, decimal strings, date-time strings, UTF-8
varchar and text, and binary data. Omitted attributes keep their existing
values during partial updates. Explicit null values and incompatible types
are rejected. See the [data contracts](docs/contracts.md) for limits and errors.

Version 1 uses new eav_v1_ tables and can install them repeatedly. It does not
import rows from the historical Workbench schema or implement entity
relationships. PHP 5.5 is no longer supported.

## Tests

```sh
composer validate --strict
composer test
composer test:integration
```

The integration command uses the same database environment variables as the
example. Run it against a disposable database.
