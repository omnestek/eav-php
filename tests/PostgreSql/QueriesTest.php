<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\PostgreSql;

use Omnestek\Phpeav\Persistence\PostgreSql\Queries;
use Omnestek\Phpeav\Persistence\PostgreSql\Schema;
use PDO;
use PHPUnit\Framework\TestCase;

final class QueriesTest extends TestCase
{
    private PDO $connection;
    private int $typeId;
    private Queries $queries;

    protected function setUp(): void
    {
        $dsn = getenv('EAV_PG_DSN');
        self::assertNotFalse($dsn, 'Set EAV_PG_DSN to a disposable PostgreSQL database with PostGIS available.');
        self::assertStringStartsWith('pgsql:', $dsn);
        $this->connection = new PDO(
            $dsn,
            getenv('EAV_PG_USER') ?: '',
            getenv('EAV_PG_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false],
        );

        Schema::install($this->connection);
        $this->connection->beginTransaction();
        $this->typeId = random_int(1_000, PHP_INT_MAX - 1);
        $this->queries = new Queries($this->connection);
        $this->insertScope($this->typeId);
        $this->insertScope($this->typeId + 1);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->inTransaction()) {
            $this->connection->rollBack();
        }
    }

    public function testDecimalRangeIsExactInclusiveScopedAndOrdered(): void
    {
        $this->insertDecimal($this->typeId, 3, 'price', '12345678901234.123456');
        $this->insertDecimal($this->typeId, 2, 'price', '12345678901234.123456');
        $this->insertDecimal($this->typeId, 1, 'price', '12345678901234.123457');
        $this->insertDecimal($this->typeId, 4, 'price', '12345678901234.123455');
        $this->insertDecimal($this->typeId, 5, 'cost', '12345678901234.123456');
        $this->insertDecimal($this->typeId + 1, 6, 'price', '12345678901234.123456');

        $minimum = '12345678901234.123456';
        $maximum = '12345678901234.123457';
        self::assertSame([2, 3, 1], $this->queries->findDecimalRange($this->typeId, 'price', $minimum, $maximum));
        self::assertSame([2], $this->queries->findDecimalRange($this->typeId, 'price', $minimum, $maximum, 1));
        self::assertSame([], $this->queries->findDecimalRange($this->typeId, 'price', '-2', '-1'));
    }

    public function testDistanceUsesMetersAndLongitudeFirstWithDeterministicTies(): void
    {
        $longitude = -99.1332;
        $latitude = 19.4326;
        $this->insertPoint($this->typeId, 3, 'location', $longitude, $latitude);
        $this->insertPoint($this->typeId, 2, 'location', $longitude, $latitude);
        $this->insertPoint($this->typeId, 1, 'location', $longitude, $latitude + 0.005);
        $this->insertPoint($this->typeId, 4, 'location', $longitude, $latitude + 0.02);
        $this->insertPoint($this->typeId, 5, 'other_location', $longitude, $latitude);
        $this->insertPoint($this->typeId + 1, 6, 'location', $longitude, $latitude);

        self::assertSame([2, 3, 1], $this->queries->findWithinDistance($this->typeId, 'location', $longitude, $latitude, 1000.0));
        self::assertSame([2, 3], $this->queries->findWithinDistance($this->typeId, 'location', $longitude, $latitude, 0.0));
        self::assertSame([2], $this->queries->findWithinDistance($this->typeId, 'location', $longitude, $latitude, 1000.0, 1));
    }

    private function insertScope(int $typeId): void
    {
        $this->connection->prepare('INSERT INTO eav_entity_types (id, code) VALUES (?, ?)')
            ->execute([$typeId, 'queries_' . $typeId]);
        $this->connection->prepare(
            "INSERT INTO eav_attributes (type_id, name, value_kind)
             SELECT ?, name, kind FROM (VALUES ('price', 'decimal'), ('cost', 'decimal'),
             ('location', 'point'), ('other_location', 'point')) AS attributes(name, kind)"
        )->execute([$typeId]);
        $this->connection->prepare('INSERT INTO eav_entities (type_id, id) SELECT ?, id FROM generate_series(1, 6) AS id')
            ->execute([$typeId]);
    }

    private function insertDecimal(int $typeId, int $entityId, string $attribute, string $value): void
    {
        $this->connection->prepare(
            'INSERT INTO eav_values_numeric (type_id, entity_id, attribute_name, value) VALUES (?, ?, ?, ?)'
        )->execute([$typeId, $entityId, $attribute, $value]);
    }

    private function insertPoint(int $typeId, int $entityId, string $attribute, float $longitude, float $latitude): void
    {
        $this->connection->prepare(
            'INSERT INTO eav_values_geography (type_id, entity_id, attribute_name, value)
             VALUES (?, ?, ?, CAST(ST_SetSRID(ST_MakePoint(?, ?), 4326) AS geography))'
        )->execute([$typeId, $entityId, $attribute, $longitude, $latitude]);
    }
}
