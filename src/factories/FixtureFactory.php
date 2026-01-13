<?php
namespace factories;

use entities\Fixture;

class FixtureFactory implements IFactory 
{
    public function create(array $object) 
    {
        return new Fixture(
            $object['id'],
            $object['name'],
            $object['manufacturer'],
            $object['reference'],
            $object['address'] ?? null,
            $object['modes'] ?? []
        );
    }
}