<?php
namespace factories;

use entities\Spectacle;

class SpectacleFactory implements IFactory
{
    public function create(array $object)
    {
        return new Spectacle(
            $object['id'],
            $object['name'],
            $object['elements'] ?? []
        );
    }
}