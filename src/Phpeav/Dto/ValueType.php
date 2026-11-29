<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Dto;

use InvalidArgumentException;

enum ValueType: string
{
    case Integer = 'int';
    case Decimal = 'decimal';
    case DateTime = 'datetime';
    case Varchar = 'varchar';
    case Text = 'text';
    case Blob = 'blob';

    public function normalize(mixed $value): int|string
    {
        if ($this === self::Integer) {
            if (is_int($value) && $value >= -2_147_483_648 && $value <= 2_147_483_647) {
                return $value;
            }

            throw new InvalidArgumentException('Expected a signed 32-bit integer.');
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException("Expected a string for {$this->value}.");
        }

        return match ($this) {
            self::Decimal => self::normalizeDecimal($value),
            self::DateTime => self::normalizeDateTime($value),
            self::Varchar => preg_match('/\A.{0,255}\z/su', $value) === 1
                ? $value
                : throw new InvalidArgumentException('Expected UTF-8 text of up to 255 characters.'),
            self::Text => strlen($value) <= 65_535 && preg_match('//u', $value) === 1
                ? $value
                : throw new InvalidArgumentException('Expected UTF-8 text of up to 65,535 bytes.'),
            self::Blob => strlen($value) <= 65_535
                ? $value
                : throw new InvalidArgumentException('Expected binary data of up to 65,535 bytes.'),
        };
    }

    private static function normalizeDecimal(string $value): string
    {
        if (preg_match('/\A([+-]?)([0-9]+)(?:\.([0-9]{1,6}))?\z/', $value, $parts) !== 1) {
            throw new InvalidArgumentException('Expected a decimal string with up to six decimal places.');
        }

        $whole = ltrim($parts[2], '0');
        if (strlen($whole) > 14) {
            throw new InvalidArgumentException('Expected a decimal string that fits DECIMAL(20,6).');
        }

        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($parts[3] ?? '', 6, '0');
        $negative = $parts[1] === '-' && ($whole !== '0' || $fraction !== '000000');

        return ($negative ? '-' : '') . $whole . '.' . $fraction;
    }

    private static function normalizeDateTime(string $value): string
    {
        if (preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2}) (?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]\z/', $value, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new InvalidArgumentException('Expected a valid MySQL datetime string in Y-m-d H:i:s format.');
        }

        return $value;
    }
}
