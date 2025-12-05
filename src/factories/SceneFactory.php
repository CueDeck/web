<?php
namespace factories;

use entities\Scene;

class SceneFactory implements IFactory {
    public function create(array $object) {
        return new Scene(
            $object['id'],
            $object['name'],
            $object['time'] ?? 10,
            $object['fadein'] ?? 0,
            $object['fadeout'] ?? 0,
            $object['intensity'] ?? 255,
            $object['date'] ?? date('Y-m-d')
        );
    }
}