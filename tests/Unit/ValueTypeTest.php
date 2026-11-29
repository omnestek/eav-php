<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Tests\Unit;

use InvalidArgumentException;
use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Dto\ValueType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValueTypeTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testNormalizesValues(string $type, mixed $value, int|string $expected): void
    {
        self::assertSame($expected, ValueType::from($type)->normalize($value));
    }

    public static function validValues(): iterable
    {
        yield 'zero' => ['int', 0, 0];
        yield 'minimum integer' => ['int', -2_147_483_648, -2_147_483_648];
        yield 'maximum integer' => ['int', 2_147_483_647, 2_147_483_647];
        yield 'decimal precision' => ['decimal', '99999999999999.123456', '99999999999999.123456'];
        yield 'decimal padding' => ['decimal', '-0002.001', '-2.001000'];
        yield 'decimal negative zero' => ['decimal', '-0.000', '0.000000'];
        yield 'decimal explicit positive' => ['decimal', '+1', '1.000000'];
        yield 'leap day' => ['datetime', '2024-02-29 23:59:59', '2024-02-29 23:59:59'];
        yield 'minimum datetime' => ['datetime', '1000-01-01 00:00:00', '1000-01-01 00:00:00'];
        yield 'empty varchar' => ['varchar', '', ''];
        yield '255 Unicode characters' => ['varchar', str_repeat('界', 255), str_repeat('界', 255)];
        yield 'text byte limit' => ['text', str_repeat('界', 21_845), str_repeat('界', 21_845)];
        yield 'empty blob' => ['blob', '', ''];
        yield 'arbitrary binary bytes' => ['blob', "\x00\xff\xc3", "\x00\xff\xc3"];
        yield 'blob byte limit' => ['blob', str_repeat("\xff", 65_535), str_repeat("\xff", 65_535)];
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $type, mixed $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        ValueType::from($type)->normalize($value);
    }

    public static function invalidValues(): iterable
    {
        yield 'boolean' => ['int', true];
        yield 'numeric string as integer' => ['int', '12'];
        yield 'integer underflow' => ['int', -2_147_483_649];
        yield 'integer overflow' => ['int', 2_147_483_648];
        yield 'float as decimal' => ['decimal', 1.2];
        yield 'decimal whole overflow' => ['decimal', '100000000000000'];
        yield 'decimal excess scale' => ['decimal', '0.0000001'];
        yield 'decimal exponent' => ['decimal', '1e2'];
        yield 'decimal trailing newline' => ['decimal', "1\n"];
        yield 'wrong datetime format' => ['datetime', '2024-01-01T10:03:00'];
        yield 'invalid leap day' => ['datetime', '2023-02-29 00:00:00'];
        yield 'date out of MySQL range' => ['datetime', '0999-12-31 23:59:59'];
        yield 'invalid hour' => ['datetime', '2024-01-01 24:00:00'];
        yield 'varchar character overflow' => ['varchar', str_repeat('界', 256)];
        yield 'invalid UTF-8 varchar' => ['varchar', "\xc3"];
        yield 'invalid UTF-8 text' => ['text', "\xff"];
        yield 'text byte overflow' => ['text', str_repeat('界', 21_845) . 'a'];
        yield 'blob byte overflow' => ['blob', str_repeat("\xff", 65_536)];
        yield 'non-string blob' => ['blob', []];
    }

    public function testExplicitNullIsDifferentFromAnOmittedAttribute(): void
    {
        $entity = (new EntityDto())->setAttributes(['comment' => null]);
        $attributes = $entity->getAttributes();

        self::assertArrayHasKey('comment', $attributes);
        self::assertArrayNotHasKey('summary', $attributes);

        $this->expectException(InvalidArgumentException::class);

        ValueType::Text->normalize($attributes['comment']);
    }
}
