<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Services;

use LogicException;
use Omnestek\Phpeav\Dto\ValueType;
use Omnestek\Phpeav\Persistence\PdoEavRepository;

class MetaService
{
    public function __construct(private readonly ?PdoEavRepository $repository = null)
    {
    }

    public function registerType(int $typeId, string $code): void
    {
        $this->repository()->registerType($typeId, $code);
    }

    public function registerAttribute(int $typeId, string $name, ValueType $type): void
    {
        $this->repository()->registerAttribute($typeId, $name, $type);
    }

    private function repository(): PdoEavRepository
    {
        return $this->repository ?? throw new LogicException('Configure an EAV repository before registering metadata.');
    }
}
