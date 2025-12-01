<?php
namespace factory;

use entities\Sequence;

class SequenceFactory implements IFactory{
    public function create(array $object): Sequence
    {
        return new Sequence($object['id'], $object['name'], $object['dateCreation'], $object['dateLastModif'], $object['scenes'] ?? []);
    }
}