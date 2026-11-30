<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\PostgreSql;

use Omnestek\Phpeav\Persistence\PostgreSql\Schema;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase
{
    public function testReinstallPreservesRegisteredAttributesAndValues(): void
    {
        $connection = $this->connect();
        Schema::install($connection);
        $typeId = random_int(1, PHP_INT_MAX);

        try {
            $this->registerPrice($connection, $typeId);
            $insert = $connection->prepare(
                "INSERT INTO eav_values_numeric (type_id, entity_id, attribute_name, value) VALUES (?, 1, 'price', 12.345678)"
            );
            $insert->execute([$typeId]);

            Schema::install($connection);

            $select = $connection->prepare('SELECT value FROM eav_values_numeric WHERE type_id = ?');
            $select->execute([$typeId]);
            self::assertSame('12.345678', $select->fetchColumn());
        } finally {
            $delete = $connection->prepare('DELETE FROM eav_entity_types WHERE id = ?');
            $delete->execute([$typeId]);
        }
    }

    public function testPointTableRejectsAnAttributeRegisteredAsDecimal(): void
    {
        $connection = $this->connect();
        Schema::install($connection);
        $connection->beginTransaction();

        try {
            $typeId = random_int(1, PHP_INT_MAX);
            $this->registerPrice($connection, $typeId);
            $insert = $connection->prepare(
                "INSERT INTO eav_values_geography (type_id, entity_id, attribute_name, value)
                 VALUES (?, 1, 'price', ST_SetSRID(ST_MakePoint(-99.1, 19.4), 4326)::geography)"
            );

            $this->expectException(PDOException::class);
            $this->expectExceptionCode('23503');
            $insert->execute([$typeId]);
        } finally {
            $connection->rollBack();
        }
    }

    private function connect(): PDO
    {
        $dsn = getenv('EAV_PG_DSN');
        if ($dsn === false) {
            self::markTestSkipped('Set EAV_PG_DSN to a disposable PostgreSQL database.');
        }

        return new PDO($dsn, getenv('EAV_PG_USER') ?: null, getenv('EAV_PG_PASSWORD') ?: null);
    }

    private function registerPrice(PDO $connection, int $typeId): void
    {
        $insert = $connection->prepare('INSERT INTO eav_entity_types (id, code) VALUES (?, ?)');
        $insert->execute([$typeId, "schema_test_$typeId"]);
        $connection->prepare('INSERT INTO eav_entities (type_id, id) VALUES (?, 1)')->execute([$typeId]);
        $connection->prepare("INSERT INTO eav_attributes (type_id, name, value_kind) VALUES (?, 'price', 'decimal')")
            ->execute([$typeId]);
    }
}
