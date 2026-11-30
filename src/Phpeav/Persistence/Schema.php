<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Persistence;

use LogicException;
use PDO;
use PDOException;
use RuntimeException;

final class Schema
{
    public static function install(PDO $connection): void
    {
        if ($connection->inTransaction()) {
            throw new LogicException('Install the schema outside a transaction.');
        }

        $sql = file_get_contents(__DIR__ . '/../../../database/migrations/001_initial.sql');
        if ($sql === false) {
            throw new RuntimeException('Could not read the initial EAV migration.');
        }

        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '' && $connection->exec($statement) === false) {
                throw new PDOException($connection->errorInfo()[2] ?? 'Could not install the EAV schema.');
            }
        }
    }
}
