<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Persistence\PostgreSql;

use InvalidArgumentException;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class Schema
{
    public static function install(PDO $connection): void
    {
        if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            throw new InvalidArgumentException('The pilot schema requires a PostgreSQL connection.');
        }
        if ($connection->inTransaction()) {
            throw new LogicException('Install the PostgreSQL pilot schema outside a transaction.');
        }

        $sql = file_get_contents(dirname(__DIR__, 4) . '/database/postgresql/001_initial.sql');
        if ($sql === false) {
            throw new RuntimeException('Could not read the PostgreSQL pilot migration.');
        }

        if (!$connection->beginTransaction()) {
            throw new PDOException('Could not start the PostgreSQL pilot migration.');
        }
        try {
            if ($connection->exec($sql) === false || !$connection->commit()) {
                throw new PDOException($connection->errorInfo()[2] ?? 'Could not install the PostgreSQL pilot schema.');
            }
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }
}
