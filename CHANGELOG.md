# Changelog

## 1.0.0 candidate

- Configure Composer PSR-4 autoloading and automated tests on PHP 8.4 and 8.5.
- Install the EAV schema on MySQL 8.4 and persist entities with typed attributes through PDO.
- Register metadata, create and read entities, and update selected attributes transactionally.
- Extend entity metadata after installation with a runtime account restricted to data operations.
- Batch metadata lookups and value writes while preserving rollback across batches.
- Require PHP 8.4 and PDO MySQL. The new schema does not import data from the historical SQL model.
