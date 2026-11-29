<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Integration;

use InvalidArgumentException;
use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Dto\ValueType;
use Omnestek\Phpeav\Persistence\PdoEavRepository;
use Omnestek\Phpeav\Persistence\Schema;
use Omnestek\Phpeav\Services\MetaService;
use Omnestek\Phpeav\Services\OnticService;
use PDO;
use PHPUnit\Framework\TestCase;

final class EavServicesTest extends TestCase
{
    private PDO $connection;
    private MetaService $metadata;
    private OnticService $entities;

    protected function setUp(): void
    {
        $dsn = getenv('EAV_TEST_DSN');
        self::assertNotFalse($dsn, 'Set EAV_TEST_DSN to a disposable MySQL database.');
        $this->connection = new PDO(
            $dsn,
            getenv('EAV_TEST_USER') ?: '',
            getenv('EAV_TEST_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Schema::install($this->connection);
        $this->connection->beginTransaction();
        $repository = new PdoEavRepository($this->connection);
        $this->metadata = new MetaService($repository);
        $this->entities = new OnticService($repository);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->inTransaction()) {
            $this->connection->rollBack();
        }
    }

    public function testPublicApiCreatesReadsAndPartiallyUpdatesAnEntity(): void
    {
        $this->metadata->registerType(901, 'product');
        $this->metadata->registerAttribute(901, 'name', ValueType::Varchar);
        $this->metadata->registerAttribute(901, 'price', ValueType::Decimal);
        $this->entities->save(
            (new EntityDto())->setEntityType(901)->setEntityId(1)
                ->setAttributes(['name' => 'Mesa', 'price' => '29.95'])
        );

        self::assertSame('29.950000', $this->entities->get(901, 1)->getAttributes()['price']);

        $this->entities->update(901, 1, ['name' => 'Mesa alta']);

        $attributes = $this->entities->get(901, 1)->getAttributes();
        self::assertSame('Mesa alta', $attributes['name']);
        self::assertSame('29.950000', $attributes['price']);
    }

    public function testInvalidUpdateLeavesTheSavedValuesUnchanged(): void
    {
        $this->metadata->registerType(902, 'stock');
        $this->metadata->registerAttribute(902, 'quantity', ValueType::Integer);
        $this->entities->save(
            (new EntityDto())->setEntityType(902)->setEntityId(1)
                ->setAttributes(['quantity' => 4])
        );

        try {
            $this->entities->update(902, 1, ['quantity' => 9, 'unknown' => 3]);
            self::fail('An unknown attribute must be rejected.');
        } catch (InvalidArgumentException) {
            self::assertSame(['quantity' => 4], $this->entities->get(902, 1)->getAttributes());
        }

        try {
            $this->entities->update(902, 1, ['quantity' => '9']);
            self::fail('A string must be rejected for an integer attribute.');
        } catch (InvalidArgumentException) {
            self::assertSame(['quantity' => 4], $this->entities->get(902, 1)->getAttributes());
        }
    }

    public function testPdoReadsRejectNumericStringsAsIdentifiers(): void
    {
        $this->metadata->registerType(903, 'strict_ids');
        $this->entities->save((new EntityDto())->setEntityType(903)->setEntityId(1));

        $this->expectException(\TypeError::class);
        $this->entities->get('903', 1);
    }

    public function testValidateRejectsValuesWithoutWritingTheEntity(): void
    {
        $this->metadata->registerType(904, 'validation');
        $this->metadata->registerAttribute(904, 'quantity', ValueType::Integer);
        $entity = (new EntityDto())->setEntityType(904)->setEntityId(1)
            ->setAttributes(['quantity' => 7]);
        $this->entities->validate($entity);

        try {
            $this->entities->get(904, 1);
            self::fail('Validation should not create an entity.');
        } catch (\OutOfBoundsException) {
            self::assertTrue($this->connection->inTransaction());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->entities->validate($entity->setAttributes(['quantity' => '7']));
    }
}
