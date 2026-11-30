<?php

declare(strict_types=1);

namespace Omnestek\Phpeav\Services;

use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Interfaces\OnticData\EntityInterface;
use Omnestek\Phpeav\Persistence\PdoEavRepository;

/**
 * Created by PhpStorm.
 * User: oalvarado
 * Date: 12/02/17
 * Time: 21:18
 */
class OnticService
{
    /**
     * @var EntityInterface|PdoEavRepository
     */
    protected $entityRepository;

    public function __construct(EntityInterface|PdoEavRepository $entityRepository)
    {
        $this->entityRepository = $entityRepository;
    }

    /**
     * @param EntityDto $entityDto
     */
    public function save(EntityDto $entityDto)
    {
        if ($this->entityRepository instanceof PdoEavRepository) {
            $this->entityRepository->create($entityDto);
            return;
        }

        $this->entityRepository->saveEntity($entityDto);
    }

    /**
     * @param EntityDto $entityDto
     */
    public function validate(EntityDto $entityDto)
    {
        if ($this->entityRepository instanceof PdoEavRepository) {
            $this->entityRepository->validate($entityDto);
        }
    }

    public function get($entityTypeId, $entityId)
    {
        if ($this->entityRepository instanceof PdoEavRepository) {
            return $this->entityRepository->get($entityTypeId, $entityId);
        }

        return $this->entityRepository->getEntity($entityTypeId, $entityId);
    }

    public function update(int $entityTypeId, int $entityId, array $attributes): void
    {
        if ($this->entityRepository instanceof PdoEavRepository) {
            $this->entityRepository->update($entityTypeId, $entityId, $attributes);
            return;
        }

        $this->entityRepository->updateEntity($entityTypeId, $entityId, $attributes);
    }
}
