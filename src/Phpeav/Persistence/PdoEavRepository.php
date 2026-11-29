<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Persistence;

use InvalidArgumentException;
use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Dto\ValueType;
use OutOfBoundsException;
use PDO;
use PDOStatement;
use Throwable;

final class PdoEavRepository
{
    public function __construct(private readonly PDO $connection)
    {
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    public function registerType(int $typeId, string $code): void
    {
        $this->requirePositiveId($typeId);
        if (preg_match('/\A.{1,255}\z/us', $code) !== 1) {
            throw new InvalidArgumentException('Type codes must have 1 to 255 UTF-8 characters.');
        }

        $insert = $this->connection->prepare('INSERT INTO eav_v1_entity_types (id, code) VALUES (?, ?)');
        $insert->execute([$typeId, $code]);
    }

    public function registerAttribute(int $typeId, string $name, ValueType $type): void
    {
        $this->requirePositiveId($typeId);
        $this->requireAttributeName($name);

        $insert = $this->connection->prepare(
            'INSERT INTO eav_v1_attributes (type_id, name, value_type) VALUES (?, ?, ?)'
        );
        $insert->execute([$typeId, $name, $type->value]);
    }

    public function create(EntityDto $entity): void
    {
        [$typeId, $entityId, $attributes] = $this->entityInput($entity);

        $this->writeAtomically(function () use ($typeId, $entityId, $attributes): void {
            $insert = $this->connection->prepare('INSERT INTO eav_v1_entities (type_id, id) VALUES (?, ?)');
            $insert->execute([$typeId, $entityId]);
            $this->writeValues($typeId, $entityId, $attributes);
        });
    }

    public function validate(EntityDto $entity): void
    {
        [$typeId, , $attributes] = $this->entityInput($entity);
        $findEntityType = $this->connection->prepare('SELECT id FROM eav_v1_entity_types WHERE id = ?');
        $findEntityType->execute([$typeId]);
        if ($findEntityType->fetchColumn() === false) {
            throw new InvalidArgumentException('Unknown entity type.');
        }
        $findEntityType->closeCursor();

        $findType = $this->attributeTypeQuery();
        foreach ($attributes as $name => $value) {
            $this->normalizeAttribute($findType, $typeId, $name, $value);
        }
    }

    public function get(int $typeId, int $entityId): EntityDto
    {
        $this->requirePositiveId($typeId);
        $this->requirePositiveId($entityId);
        $select = $this->connection->prepare(
            'SELECT payload.attribute_name, definition.value_type, payload.value_bytes
             FROM eav_v1_entities AS entity
             LEFT JOIN eav_v1_values AS payload
               ON payload.type_id = entity.type_id AND payload.entity_id = entity.id
             LEFT JOIN eav_v1_attributes AS definition
               ON definition.type_id = payload.type_id AND definition.name = payload.attribute_name
             WHERE entity.type_id = ? AND entity.id = ?
             ORDER BY payload.attribute_name'
        );
        $select->execute([$typeId, $entityId]);
        $row = $select->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new OutOfBoundsException('Entity does not exist.');
        }

        $attributes = [];
        do {
            if ($row['attribute_name'] !== null) {
                $attributes[$row['attribute_name']] = $row['value_type'] === ValueType::Integer->value
                    ? (int) $row['value_bytes']
                    : $row['value_bytes'];
            }
        } while ($row = $select->fetch(PDO::FETCH_ASSOC));

        return (new EntityDto())->setEntityType($typeId)->setEntityId($entityId)->setAttributes($attributes);
    }

    public function update(int $typeId, int $entityId, array $attributes): void
    {
        $this->requirePositiveId($typeId);
        $this->requirePositiveId($entityId);
        $this->writeAtomically(function () use ($typeId, $entityId, $attributes): void {
            $lock = $this->connection->prepare(
                'SELECT id FROM eav_v1_entities WHERE type_id = ? AND id = ? FOR UPDATE'
            );
            $lock->execute([$typeId, $entityId]);
            if ($lock->fetchColumn() === false) {
                throw new OutOfBoundsException('Entity does not exist.');
            }
            $lock->closeCursor();

            $this->writeValues($typeId, $entityId, $attributes);
        });
    }

    private function writeValues(int $typeId, int $entityId, array $attributes): void
    {
        if ($attributes === []) {
            return;
        }

        $findType = $this->attributeTypeQuery();
        $write = $this->connection->prepare(
            'INSERT INTO eav_v1_values (type_id, entity_id, attribute_name, value_bytes) VALUES (?, ?, ?, ?) AS incoming
             ON DUPLICATE KEY UPDATE value_bytes = incoming.value_bytes'
        );
        foreach ($attributes as $name => $value) {
            $normalized = $this->normalizeAttribute($findType, $typeId, $name, $value);
            $write->bindValue(1, $typeId, PDO::PARAM_INT);
            $write->bindValue(2, $entityId, PDO::PARAM_INT);
            $write->bindValue(3, $name, PDO::PARAM_STR);
            $write->bindValue(4, (string) $normalized, PDO::PARAM_LOB);
            $write->execute();
        }
    }

    /** @return array{int, int, array} */
    private function entityInput(EntityDto $entity): array
    {
        $typeId = $entity->getEntityType();
        $entityId = $entity->getEntityId();
        $this->requirePositiveId($typeId);
        $this->requirePositiveId($entityId);
        $attributes = $entity->getAttributes();
        if (!is_array($attributes)) {
            throw new InvalidArgumentException('Entity attributes must be an array keyed by attribute name.');
        }

        return [$typeId, $entityId, $attributes];
    }

    private function attributeTypeQuery(): PDOStatement
    {
        return $this->connection->prepare(
            'SELECT value_type FROM eav_v1_attributes WHERE type_id = ? AND name = ?'
        );
    }

    private function normalizeAttribute(PDOStatement $findType, int $typeId, int|string $name, mixed $value): int|string
    {
        $this->requireAttributeName($name);
        $findType->execute([$typeId, $name]);
        $type = $findType->fetchColumn();
        $findType->closeCursor();
        if ($type === false) {
            throw new InvalidArgumentException('Unknown attribute: ' . $name);
        }

        return ValueType::from($type)->normalize($value);
    }

    private function requirePositiveId(mixed $id): void
    {
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('IDs must be positive integers.');
        }
    }

    private function requireAttributeName(mixed $name): void
    {
        if (!is_string($name) || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid attribute name.');
        }
    }

    private function writeAtomically(callable $write): void
    {
        $savepoint = $this->connection->inTransaction() ? 'eav_' . bin2hex(random_bytes(8)) : null;
        if ($savepoint === null) {
            $this->connection->beginTransaction();
        } else {
            $this->connection->exec('SAVEPOINT ' . $savepoint);
        }

        try {
            $write();
            if ($savepoint === null) {
                $this->connection->commit();
            } else {
                $this->connection->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                if ($savepoint === null) {
                    $this->connection->rollBack();
                } else {
                    $this->connection->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                    $this->connection->exec('RELEASE SAVEPOINT ' . $savepoint);
                }
            }
            throw $exception;
        }
    }
}
