# eav-php

Entity–attribute–value persistence with PHP and MySQL.

## Requirements

- PHP 8.4 or 8.5 with PDO MySQL
- Composer
- MySQL 8.4

## Quickstart

Run the example from a checkout. Use an empty, disposable MySQL database and
two accounts. The migration account needs permission to create the schema.
Give the runtime account only SELECT, INSERT, UPDATE and DELETE privileges
on that database. For example, a database administrator can run:

```sql
CREATE DATABASE eav_test CHARACTER SET utf8mb4;
CREATE USER 'eav_migration'@'localhost' IDENTIFIED BY 'replace-migration-password';
CREATE USER 'eav_runtime'@'localhost' IDENTIFIED BY 'replace-runtime-password';
GRANT CREATE, REFERENCES, SELECT ON eav_test.* TO 'eav_migration'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON eav_test.* TO 'eav_runtime'@'localhost';
```

```sh
composer install
export EAV_TEST_DSN='mysql:host=127.0.0.1;port=3306;dbname=eav_test;charset=utf8mb4'
export EAV_TEST_USER=eav_migration
export EAV_TEST_PASSWORD='replace-migration-password'
export EAV_TEST_RUNTIME_USER=eav_runtime
export EAV_TEST_RUNTIME_PASSWORD='replace-runtime-password'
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

Run the migration once per database. Register new entity types and attribute
definitions at runtime with the restricted account. These operations add
rows to the existing tables and require no schema changes. Attribute writes
use batches of up to 32 values. The MySQL integration test measures two
metadata reads and three INSERT statements when creating an entity with
40 attributes, including the entity row itself.

## Tests

```sh
composer validate --strict
composer test
composer test:integration
```

The integration command uses the same database environment variables as the
example. Run it against a separate disposable database. For the suite only,
grant its migration account INSERT, UPDATE and DELETE too, so it can arrange
and clean up test data.

## PostgreSQL and PostGIS pilot

The [2.0 pilot plan](docs/plan-2.0.md) includes a separate PostgreSQL schema,
typed searches, PostgreSQL integration tests and a reproducible benchmark.
The example above remains the MySQL installation path.
