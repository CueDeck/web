<?php
namespace factory;

use entities\Channel;
use entities\ChannelType;

class ChannelFactory implements IFactory{
    public function create(array $object)
    {
        return new Channel($object['idFixture'], $object['numChannel'], $object['value'] ?? 0, ChannelType::from($object['type']), $object['isTechnical']);
    }
}