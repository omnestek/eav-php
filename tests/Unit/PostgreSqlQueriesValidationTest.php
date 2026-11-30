<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Unit;

use InvalidArgumentException;
use Omnestek\Phpeav\Persistence\PostgreSql\Queries;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PostgreSqlQueriesValidationTest extends TestCase
{
    #[DataProvider('invalidDecimalRanges')]
    public function testRejectsInvalidDecimalArguments(array $arguments): void
    {
        $queries = $this->queriesWithoutQuerying();

        $this->expectException(InvalidArgumentException::class);
        $queries->findDecimalRange(...$arguments);
    }

    public static function invalidDecimalRanges(): iterable
    {
        yield 'invalid type' => [[0, 'price', '0', '1']];
        yield 'invalid attribute' => [[1, 'price OR 1=1', '0', '1']];
        yield 'unrepresentable scale' => [[1, 'price', '0.0000001', '1']];
        yield 'reverse range with negative numbers' => [[1, 'price', '-1', '-2']];
        yield 'reverse range below float precision' => [[1, 'price', '12345678901234.123457', '12345678901234.123456']];
        yield 'limit below minimum' => [[1, 'price', '0', '1', 0]];
        yield 'limit above maximum' => [[1, 'price', '0', '1', 1001]];
    }

    #[DataProvider('invalidDistanceSearches')]
    public function testRejectsInvalidDistanceArguments(array $arguments): void
    {
        $queries = $this->queriesWithoutQuerying();

        $this->expectException(InvalidArgumentException::class);
        $queries->findWithinDistance(...$arguments);
    }

    public static function invalidDistanceSearches(): iterable
    {
        yield 'invalid type' => [[-1, 'location', 0.0, 0.0, 100.0]];
        yield 'invalid attribute' => [[1, 'LOCATION', 0.0, 0.0, 100.0]];
        yield 'non-finite longitude' => [[1, 'location', NAN, 0.0, 100.0]];
        yield 'outside longitude bounds' => [[1, 'location', -180.1, 0.0, 100.0]];
        yield 'outside latitude bounds' => [[1, 'location', 0.0, 90.1, 100.0]];
        yield 'infinite radius' => [[1, 'location', 0.0, 0.0, INF]];
        yield 'negative radius' => [[1, 'location', 0.0, 0.0, -1.0]];
        yield 'excessive limit' => [[1, 'location', 0.0, 0.0, 100.0, 1001]];
    }

    private function queriesWithoutQuerying(): Queries
    {
        $connection = $this->createMock(PDO::class);
        $connection->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('pgsql');
        $connection->expects(self::never())->method('prepare');

        return new Queries($connection);
    }
}
