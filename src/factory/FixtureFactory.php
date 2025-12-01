<?php
namespace factory;

use entities\Fixture;

class FixtureFactory implements IFactory{
    public function create(array $object)
    {
        return new Fixture($object['id'], $object['address'], $object['brand'], $object['model'], $object['name'], $object['isOn'], $object['channels'] ?? []);
    }
}