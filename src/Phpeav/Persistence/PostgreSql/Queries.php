<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Persistence\PostgreSql;

use InvalidArgumentException;
use Omnestek\Phpeav\Dto\ValueType;
use PDO;
use PDOException;

final class Queries
{
    public function __construct(private readonly PDO $connection)
    {
        if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            throw new InvalidArgumentException('The PostgreSQL query API requires a PostgreSQL PDO connection.');
        }
    }

    /** @return list<int> */
    public function findDecimalRange(
        int $typeId,
        string $attribute,
        string $minimum,
        string $maximum,
        int $limit = 100,
    ): array {
        $this->validateScope($typeId, $attribute, $limit);
        $minimum = ValueType::Decimal->normalize($minimum);
        $maximum = ValueType::Decimal->normalize($maximum);
        if (self::compareDecimals($minimum, $maximum) > 0) {
            throw new InvalidArgumentException('The minimum cannot exceed the maximum.');
        }

        return $this->selectIds(
            <<<'SQL'
            SELECT entity_id
            FROM eav_values_numeric
            WHERE type_id = :type_id
              AND attribute_name = :attribute
              AND value BETWEEN CAST(:minimum AS numeric) AND CAST(:maximum AS numeric)
            ORDER BY value, entity_id
            LIMIT :max_rows
            SQL,
            ['type_id' => $typeId, 'attribute' => $attribute, 'minimum' => $minimum,
                'maximum' => $maximum, 'max_rows' => $limit],
        );
    }

    /** @return list<int> */
    public function findWithinDistance(
        int $typeId,
        string $attribute,
        float $longitude,
        float $latitude,
        float $meters,
        int $limit = 100,
    ): array {
        $this->validateScope($typeId, $attribute, $limit);
        if (!is_finite($longitude) || $longitude < -180.0 || $longitude > 180.0
            || !is_finite($latitude) || $latitude < -90.0 || $latitude > 90.0
            || !is_finite($meters) || $meters < 0.0
        ) {
            throw new InvalidArgumentException('Expected valid longitude, latitude, and a finite non-negative distance in meters.');
        }

        return $this->selectIds(
            <<<'SQL'
            WITH origin AS (
                SELECT CAST(ST_SetSRID(ST_MakePoint(
                    CAST(:longitude AS double precision), CAST(:latitude AS double precision)
                ), 4326) AS geography) AS point
            )
            SELECT location.entity_id
            FROM eav_values_geography AS location
            CROSS JOIN origin
            WHERE location.type_id = :type_id
              AND location.attribute_name = :attribute
              AND ST_DWithin(location.value, origin.point, CAST(:meters AS double precision))
            ORDER BY ST_Distance(location.value, origin.point), location.entity_id
            LIMIT :max_rows
            SQL,
            ['type_id' => $typeId, 'attribute' => $attribute,
                'longitude' => json_encode($longitude, JSON_THROW_ON_ERROR),
                'latitude' => json_encode($latitude, JSON_THROW_ON_ERROR),
                'meters' => json_encode($meters, JSON_THROW_ON_ERROR), 'max_rows' => $limit],
        );
    }

    private function validateScope(int $typeId, string $attribute, int $limit): void
    {
        if ($typeId <= 0 || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $attribute) !== 1) {
            throw new InvalidArgumentException('Expected a positive type ID and a valid attribute name.');
        }
        if ($limit < 1 || $limit > 1000) {
            throw new InvalidArgumentException('The result limit must be between 1 and 1000.');
        }
    }

    private static function compareDecimals(string $left, string $right): int
    {
        $leftNegative = str_starts_with($left, '-');
        $rightNegative = str_starts_with($right, '-');
        if ($leftNegative !== $rightNegative) {
            return $leftNegative ? -1 : 1;
        }

        $leftMagnitude = str_pad(str_replace(['-', '.'], '', $left), 20, '0', STR_PAD_LEFT);
        $rightMagnitude = str_pad(str_replace(['-', '.'], '', $right), 20, '0', STR_PAD_LEFT);

        return $leftNegative ? strcmp($rightMagnitude, $leftMagnitude) : strcmp($leftMagnitude, $rightMagnitude);
    }

    /**
     * @param array<string, int|string> $parameters
     * @return list<int>
     */
    private function selectIds(string $sql, array $parameters): array
    {
        $statement = $this->connection->prepare($sql);
        if ($statement === false) {
            throw new PDOException($this->connection->errorInfo()[2] ?? 'Could not prepare the PostgreSQL query.');
        }

        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if (!$statement->execute()) {
            throw new PDOException($statement->errorInfo()[2] ?? 'Could not execute the PostgreSQL query.');
        }

        return array_map(static fn (int|string $id): int => (int) $id, $statement->fetchAll(PDO::FETCH_COLUMN));
    }
}
