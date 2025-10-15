<?php

namespace models;

use entities\Device;
use gateways\DeviceGateway;
use config\Connection;

/**
 * @author Gabriel COUDEL-KOUMBA
 */
class DeviceModel
{
    private $gateway;

    public function __construct() { 
        global $dsn, $user, $passwd; 
        $this->gateway = new DeviceGateway(new Connection($dsn,$user,$passwd)); 
    }

    public function getAllDevices(): array
    {
        $result = $this->gateway->selectAll();
        $devices = [];
        foreach ($result as $value)
        {
            $devices[] = new Device(
                $value['id'],
                $value['address'],
                $value['brand'],
                $value['model'],
                $value['type']
            );
        }
        return $devices;
    }

    public function getDeviceById(int $id): Device
    {
        $result = $this->gateway->selectById($id);
        $value = $result[0];
        return new Device($value['id'],
            $value['address'],
            $value['brand'],
            $value['model'],
            $value['type']);
    }

    public function getLastInsertedId(): int
    {
        return $this->gateway->getLastInsertedId();
    }

    public function updateDevice(Device $device)
    {
        return $this->gateway->updateDevice($device);
    }

    public function addDevice(Device $device)
    {
        return $this->gateway->insertDevice($device);
    }

    public function deleteDevice(int $deviceId)
    {
        return $this->gateway->deleteDevice($deviceId);
    }
}