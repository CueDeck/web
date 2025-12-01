<?php
namespace factory;

use entities\User;

class UserFactory implements IFactory{
    public function create(array $object)
    {
        return new User($object['id'], $object['username'], $object['email'], $object['password'], $object['isAdmin'], $object['elements'] ?? []);
    }
}