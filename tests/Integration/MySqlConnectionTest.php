<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;

final class MySqlConnectionTest extends TestCase
{
    public function testIntegrationDatabaseIsReachable(): void
    {
        $dsn = getenv('EAV_TEST_DSN');
        self::assertNotFalse($dsn, 'Set EAV_TEST_DSN to a disposable MySQL database.');
        self::assertStringStartsWith('mysql:', $dsn);

        $connection = new PDO(
            $dsn,
            getenv('EAV_TEST_USER') ?: '',
            getenv('EAV_TEST_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        self::assertSame(1, (int) $connection->query('SELECT 1')->fetchColumn());
    }
}
