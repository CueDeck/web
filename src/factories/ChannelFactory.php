<?php
namespace factories;

use entities\Channel;

class ChannelFactory implements IFactory
{
    public function create(array $object)
    {
        return new Channel(
            $object['id'],
            $object['numChannel'],
            $object['value'] ?? 0,
            // Channel type as plain string (comes from API)
            $object['type'],
            $object['isTechnical'] ?? 0
        );
    }
}
