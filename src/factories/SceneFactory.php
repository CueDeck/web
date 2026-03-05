<?php
namespace factories;

use entities\Scene;

class SceneFactory implements IFactory
{
    public function create(array $object)
    {
        $object['time'] = $object['time'] ?? 10;
        $object['fadeIn'] = $object['fadeIn'] ?? 0;
        $object['fadeOut'] = $object['fadeOut'] ?? 0;
        $object['intensity'] = $object['intensity'] ?? 255;
        $object['date'] = $object['date'] ?? date('Y-m-d');
        $object['elements'] = $object['elements'] ?? [];
        return new Scene($object);
    }
}
