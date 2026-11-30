<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Unit;

use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Interfaces\MetaData\AttributeInterface;
use Omnestek\Phpeav\Interfaces\OnticData\EntityInterface;
use PHPUnit\Framework\TestCase;

final class AutoloadTest extends TestCase
{
    public function testComposerLoadsTheExistingPublicNamespace(): void
    {
        self::assertTrue(class_exists(EntityDto::class));
        self::assertTrue(interface_exists(EntityInterface::class));
        self::assertTrue(interface_exists(AttributeInterface::class));
    }

    public function testEntityDtoRetainsItsFluentSetters(): void
    {
        $entity = new EntityDto();
        self::assertSame($entity, $entity->setEntityType(12));
        self::assertSame($entity, $entity->setEntityId(34));
        self::assertSame(12, $entity->getEntityType());
        self::assertSame(34, $entity->getEntityId());
        self::assertSame([], $entity->getAttributes());
    }
}
