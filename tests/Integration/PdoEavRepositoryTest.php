<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Integration;

use InvalidArgumentException;
use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Dto\ValueType;
use Omnestek\Phpeav\Persistence\PdoEavRepository;
use Omnestek\Phpeav\Persistence\Schema;
use OutOfBoundsException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class PdoEavRepositoryTest extends TestCase
{
    private PDO $connection;
    private PdoEavRepository $repository;
    private int $typeId;

    protected function setUp(): void
    {
        $dsn = getenv('EAV_TEST_DSN');
        self::assertNotFalse($dsn, 'Set EAV_TEST_DSN to a disposable MySQL database.');
        self::assertStringStartsWith('mysql:', $dsn);
        $this->connection = new PDO(
            $dsn,
            getenv('EAV_TEST_USER') ?: '',
            getenv('EAV_TEST_PASSWORD') ?: '',
        );
        Schema::install($this->connection);
        $this->repository = new PdoEavRepository($this->connection);
        $this->typeId = random_int(1_000, PHP_INT_MAX);
    }

    protected function tearDown(): void
    {
        if (!isset($this->typeId)) {
            return;
        }

        if ($this->connection->inTransaction()) {
            $this->connection->rollBack();
        }

        $delete = $this->connection->prepare('DELETE FROM eav_v1_entity_types WHERE id = ?');
        $delete->execute([$this->typeId]);
    }

    public function testReapplyingMigrationPreservesRowsAndTypedValuesRoundTrip(): void
    {
        $this->repository->registerType($this->typeId, 'sample_' . $this->typeId);
        $attributes = [
            'amount' => [ValueType::Decimal, '12345678901234.125000'],
            'created' => [ValueType::DateTime, '2024-02-29 12:30:10'],
            'data' => [ValueType::Blob, "\x00\xFFbinary"],
            'label' => [ValueType::Varchar, 'Artículo'],
            'notes' => [ValueType::Text, "first\nsecond"],
            'quantity' => [ValueType::Integer, 0],
        ];
        $values = [];
        foreach ($attributes as $name => [$type, $value]) {
            $this->repository->registerAttribute($this->typeId, $name, $type);
            $values[$name] = $value;
        }

        $this->repository->create($this->entity(1, $values));
        Schema::install($this->connection);

        $saved = $this->repository->get($this->typeId, 1);
        self::assertSame($this->typeId, $saved->getEntityType());
        self::assertSame(1, $saved->getEntityId());
        self::assertSame($values, $saved->getAttributes());

        $this->repository->update($this->typeId, 1, ['quantity' => 5]);
        $values['quantity'] = 5;
        self::assertSame($values, $this->repository->get($this->typeId, 1)->getAttributes());
    }

    public function testRuntimeAccountCanExtendMetadataWithoutChangingTheSchema(): void
    {
        $runtimeUser = getenv('EAV_TEST_RUNTIME_USER');
        self::assertNotFalse($runtimeUser, 'Configure a MySQL account restricted to data operations.');
        $runtime = new PDO(
            (string) getenv('EAV_TEST_DSN'),
            $runtimeUser,
            getenv('EAV_TEST_RUNTIME_PASSWORD') ?: '',
        );
        foreach ($runtime->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            self::assertMatchesRegularExpression(
                '/^GRANT (?:USAGE|(?:SELECT|INSERT|UPDATE|DELETE)(?:, (?:SELECT|INSERT|UPDATE|DELETE))*) ON /',
                $grant
            );
        }

        $schemaBefore = $this->schemaDefinitions();
        $repository = new PdoEavRepository($runtime);
        $repository->registerType($this->typeId, 'schema_test_' . $this->typeId);
        $repository->registerAttribute($this->typeId, 'quantity', ValueType::Integer);
        $repository->create($this->entity(1, ['quantity' => 3]));
        $repository->registerAttribute($this->typeId, 'label', ValueType::Varchar);
        $repository->update($this->typeId, 1, ['label' => 'Nuevo atributo']);

        self::assertSame(['label' => 'Nuevo atributo', 'quantity' => 3], $repository->get($this->typeId, 1)->getAttributes());
        self::assertSame($schemaBefore, $this->schemaDefinitions());
    }

    public function testWideWriteBatchesMetadataReadsAndUpserts(): void
    {
        $this->registerQuantity();
        $values = [];
        for ($index = 0; $index < 40; $index++) {
            $name = sprintf('item_%02d', $index);
            $this->repository->registerAttribute($this->typeId, $name, ValueType::Integer);
            $values[$name] = $index;
        }

        $reads = $this->statementCount('Com_select');
        $inserts = $this->statementCount('Com_insert');
        $this->repository->create($this->entity(1, $values));

        self::assertSame(2, $this->statementCount('Com_select') - $reads);
        self::assertSame(3, $this->statementCount('Com_insert') - $inserts);
        self::assertSame($values, $this->repository->get($this->typeId, 1)->getAttributes());

        $changes = array_fill_keys(array_keys($values), 99);
        $changes['unknown'] = 1;
        $inserts = $this->statementCount('Com_insert');
        try {
            $this->repository->update($this->typeId, 1, $changes);
            self::fail('An unknown attribute in a later batch must abort the entire update.');
        } catch (InvalidArgumentException) {
            self::assertSame(1, $this->statementCount('Com_insert') - $inserts);
            self::assertSame($values, $this->repository->get($this->typeId, 1)->getAttributes());
        }
    }

    public function testAttributeCannotReferenceAnUnregisteredType(): void
    {
        $this->expectException(PDOException::class);
        $this->repository->registerAttribute($this->typeId, 'quantity', ValueType::Integer);
    }

    public function testDuplicateAttributeCannotChangeItsType(): void
    {
        $this->registerQuantity();
        $this->expectException(PDOException::class);
        $this->repository->registerAttribute($this->typeId, 'quantity', ValueType::Text);
    }

    public function testCreationRollsBackAfterAValueIsRejected(): void
    {
        $this->registerQuantity();

        try {
            $this->repository->create($this->entity(1, ['quantity' => 4, 'unknown' => 1]));
            self::fail('An unknown attribute must be rejected.');
        } catch (InvalidArgumentException) {
            self::assertFalse($this->connection->inTransaction());
        }

        $this->expectException(OutOfBoundsException::class);
        $this->repository->get($this->typeId, 1);
    }

    public function testFailedUpdateRollsBackOnlyItsOwnWritesInsideCallerTransaction(): void
    {
        $this->registerQuantity();
        $this->repository->registerAttribute($this->typeId, 'description', ValueType::Text);
        $this->repository->create($this->entity(1, ['quantity' => 4]));
        $this->connection->beginTransaction();
        $this->repository->create($this->entity(2, ['quantity' => 9]));

        try {
            $this->repository->update($this->typeId, 1, ['quantity' => 8, 'description' => null]);
            self::fail('An explicitly null value must be rejected.');
        } catch (InvalidArgumentException) {
            self::assertTrue($this->connection->inTransaction());
            self::assertSame(['quantity' => 4], $this->repository->get($this->typeId, 1)->getAttributes());
            self::assertSame(['quantity' => 9], $this->repository->get($this->typeId, 2)->getAttributes());
        }

        $this->connection->rollBack();
        $this->expectException(OutOfBoundsException::class);
        $this->repository->get($this->typeId, 2);
    }

    public function testEmptyEntityCanBeReadAndMissingEntityCannotBeUpdated(): void
    {
        $this->registerQuantity();
        $this->repository->create($this->entity(1, []));
        self::assertSame([], $this->repository->get($this->typeId, 1)->getAttributes());

        $this->expectException(OutOfBoundsException::class);
        $this->repository->update($this->typeId, 2, []);
    }

    private function registerQuantity(): void
    {
        $this->repository->registerType($this->typeId, 'sample_' . $this->typeId);
        $this->repository->registerAttribute($this->typeId, 'quantity', ValueType::Integer);
    }

    private function schemaDefinitions(): array
    {
        $tables = $this->connection->query("SHOW TABLES LIKE 'eav_v1_%'")->fetchAll(PDO::FETCH_COLUMN);
        sort($tables);
        $definitions = [];
        foreach ($tables as $table) {
            $quoted = str_replace('`', '``', $table);
            $definitions[$table] = $this->connection->query("SHOW CREATE TABLE `$quoted`")->fetch(PDO::FETCH_NUM)[1];
        }

        return $definitions;
    }

    private function statementCount(string $status): int
    {
        $query = $this->connection->prepare('SHOW SESSION STATUS WHERE Variable_name = ?');
        $query->execute([$status]);

        return (int) $query->fetch(PDO::FETCH_NUM)[1];
    }

    private function entity(int $id, array $attributes): EntityDto
    {
        return (new EntityDto())->setEntityType($this->typeId)->setEntityId($id)->setAttributes($attributes);
    }
}
