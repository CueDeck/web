<?php

namespace models;

use entities\Channel;
use gateways\ChannelGateway;
use config\Connection;

/**
 * @author Grégoire FORTUNÉ
 */
class ChannelModel
{
    private $gateway;

    public function __construct() { 
        global $dsn, $user, $passwd; 
        $this->gateway = new ChannelGateway(new Connection($dsn,$user,$passwd)); 
    }

    public function getAllChannels(): array
    {
        $result = $this->gateway->selectAll();
        $channels = [];
        foreach ($result as $value)
        {
            $channels[] = new Channel(
                $value['id'],
                $value['numChannel'],
                $value['type'],
                (bool)$value['isTechnical'] // Conversion explicite en boolean
            );
        }
        return $channels;
    }

    public function getChannelById(int $id): Channel
    {
        $result = $this->gateway->selectById($id);
        $value = $result[0];
        return new Channel(
            $value['id'],
            $value['numChannel'],
            $value['type'],
            (bool)$value['isTechnical'] // Conversion explicite en boolean
        );
    }

    public function updateChannel(Channel $channel, int $id, int $num)
    {
        return $this->gateway->updateChannel($channel, $id, $num);
    }

    public function addChannel(Channel $channel)
    {
        return $this->gateway->insertChannel($channel);
    }

    public function deleteChannel(int $channelId)
    {
        return $this->gateway->deleteChannel($channelId);
    }

    public function deleteChannelByNum(int $channelId, int $num)
    {
        return $this->gateway->deleteChannelByNum($channelId, $num);
    }

    public function deleteChannelsByDeviceId(int $deviceId)
    {
        return $this->gateway->deleteChannelsByDeviceId($deviceId);
    }

    public function getChannelsByDeviceId(int $deviceId): array
    {
        $result = $this->gateway->selectByDeviceId($deviceId);
        $channels = [];
        foreach ($result as $value)
        {
            $channels[] = new Channel(
                $value['id'],
                $value['numChannel'],
                $value['type'],
                (bool)$value['isTechnical'] // Conversion explicite en boolean
            );
        }
        return $channels;
    }
}