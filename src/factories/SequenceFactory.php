<?php
namespace factories;

use entities\Sequence;

class SequenceFactory implements IFactory
{
    public function create(array $object)
{
        return new Sequence(
            $object['id'],
            $object['name'],
            $object['dateCreation'],
            $object['dateLastModif'],
            $object['place'] ?? 0
        );
    }
}