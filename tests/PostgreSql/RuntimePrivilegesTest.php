<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\PostgreSql;

use Omnestek\Phpeav\Persistence\PostgreSql\Schema;
use PDO;
use PHPUnit\Framework\TestCase;

final class RuntimePrivilegesTest extends TestCase
{
    public function testDataCanGrowWithNoPrivilegeToChangeTheSchema(): void
    {
        $dsn = getenv('EAV_PG_DSN');
        self::assertNotFalse($dsn, 'Set EAV_PG_DSN to a disposable PostgreSQL database.');
        $connection = new PDO($dsn, getenv('EAV_PG_USER') ?: null, getenv('EAV_PG_PASSWORD') ?: null);
        Schema::install($connection);
        $connection->beginTransaction();

        try {
            $role = 'eav_test_' . bin2hex(random_bytes(6));
            $connection->exec("CREATE ROLE $role NOLOGIN");
            $connection->exec("GRANT USAGE ON SCHEMA public TO $role");
            $connection->exec(
                "GRANT SELECT, INSERT, UPDATE, DELETE ON
                    eav_entity_types, eav_attributes, eav_entities, eav_values_numeric, eav_values_geography
                TO $role"
            );

            $before = $this->tableDefinitions($connection);
            $connection->exec("SET LOCAL ROLE $role");
            self::assertFalse($connection->query("SELECT has_schema_privilege(current_user, 'public', 'CREATE')")->fetchColumn());
            self::assertFalse($connection->query("SELECT has_table_privilege(current_user, 'eav_attributes', 'TRIGGER')")->fetchColumn());
            $connection->exec("INSERT INTO eav_entity_types (id, code) VALUES (8001, 'runtime_scope')");
            $connection->exec("INSERT INTO eav_entities (type_id, id) VALUES (8001, 1)");
            $connection->exec("INSERT INTO eav_attributes (type_id, name, value_kind) VALUES (8001, 'price', 'decimal')");
            $connection->exec("INSERT INTO eav_values_numeric (type_id, entity_id, attribute_name, value) VALUES (8001, 1, 'price', 12.34)");

            self::assertSame('12.340000', $connection->query(
                "SELECT value FROM eav_values_numeric WHERE type_id = 8001 AND entity_id = 1 AND attribute_name = 'price'"
            )->fetchColumn());
            $connection->exec('RESET ROLE');
            self::assertSame($before, $this->tableDefinitions($connection));
        } finally {
            $connection->rollBack();
        }
    }

    /** @return list<array<string, mixed>> */
    private function tableDefinitions(PDO $connection): array
    {
        return $connection->query(
            "SELECT table_name, column_name, data_type
             FROM information_schema.columns
             WHERE table_schema = 'public' AND starts_with(table_name, 'eav_')
             ORDER BY table_name, ordinal_position"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
