<?php
namespace factory;

use entities\Scene;

class SceneFactory implements IFactory{
    public function create(array $object): Scene
    {
        return new Scene($object['id'], $object['duree'], $object['date'], $object['fadeInt'], $object['fadeOut'], $object['intensite'], $object['fixtures'] ?? []);
    }
}