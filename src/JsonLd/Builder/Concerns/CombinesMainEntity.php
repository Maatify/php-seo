<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

/** Keeps the caller's `mainEntity` next to the entities that other setters of the page add to it. */
trait CombinesMainEntity
{
    private mixed $ownMainEntity = null;

    /** @var array<string, mixed> */
    private array $addedMainEntities = [];

    public function set(string $key, mixed $value): static
    {
        if ($key !== 'mainEntity') {
            return parent::set($key, $value);
        }

        $this->ownMainEntity = is_array($value) ? $this->reindexList($value) : $value;

        return $this->refreshMainEntity();
    }

    /** Removing `mainEntity` also removes the entities that other setters added to it. */
    public function remove(string $key): static
    {
        if ($key === 'mainEntity') {
            $this->ownMainEntity = null;
            $this->addedMainEntities = [];
        }

        return parent::remove($key);
    }

    /** Replaces the entity that was added under this name. The names set the output order. */
    private function addMainEntity(string $name, mixed $entity): static
    {
        $this->addedMainEntities[$name] = $entity;
        ksort($this->addedMainEntities);

        return $this->refreshMainEntity();
    }

    private function refreshMainEntity(): static
    {
        $values = array_values($this->addedMainEntities);
        if ($this->ownMainEntity !== null) {
            array_unshift($values, $this->ownMainEntity);
        }
        if (count($values) === 1) {
            return parent::set('mainEntity', $values[0]);
        }

        $entities = [];
        foreach ($values as $value) {
            array_push($entities, ...(is_array($value) && array_is_list($value) ? $value : [$value]));
        }

        return parent::set('mainEntity', $entities);
    }
}
