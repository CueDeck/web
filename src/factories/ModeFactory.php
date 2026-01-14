<?php
namespace factories;

use entities\Mode;

class ModeFactory implements IFactory
{
    public function create(array $object) 
    {
        return new Mode(
            $object['id'],
            $object['name'],
            $object['Channels'] ?? []
        );
    }
}