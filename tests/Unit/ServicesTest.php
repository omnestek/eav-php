<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Unit;

use LogicException;
use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Interfaces\OnticData\EntityInterface;
use Omnestek\Phpeav\Services\MetaService;
use Omnestek\Phpeav\Services\OnticService;
use PHPUnit\Framework\TestCase;

final class ServicesTest extends TestCase
{
    public function testMetadataOperationsRequireAConfiguredRepository(): void
    {
        $this->expectException(LogicException::class);
        (new MetaService())->registerType(1, 'product');
    }

    public function testOnticServiceKeepsDelegatingToTheLegacyRepository(): void
    {
        $entity = new EntityDto();
        $repository = $this->createMock(EntityInterface::class);
        $repository->expects(self::once())->method('saveEntity')->with($entity);
        $repository->expects(self::once())->method('getEntity')->with(3, 5)->willReturn($entity);
        $repository->expects(self::once())->method('updateEntity')->with(3, 5, ['quantity' => 7]);
        $service = new OnticService($repository);

        $service->save($entity);
        self::assertSame($entity, $service->get(3, 5));
        $service->update(3, 5, ['quantity' => 7]);
    }
}
