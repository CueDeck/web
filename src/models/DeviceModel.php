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
        $result = $this->gateway->selectById($id)[0];
        return new Device($result['id'],
            $result['address'],
            $result['brand'],
            $result['model'],
            $result['type']);
    }

    public function searchDevice($arg):array
    {
        $result = $this->gateway->searchDevice($arg);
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

    public function getDevicesByPage($offset, $limit):array
    {
        $result = $this->gateway->selectDevicesByPage($offset, $limit);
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

    public function getNbDevices():int {
        return $this->gateway->getNbDevices();
    }

    public function getLastInsertedId(): int
    {
        return $this->gateway->getLastInsertedId();
    }

    public function updateDevice(?int $id, ?int $address, string $brand, string $model, ?string $type)
    {
        $device = new Device($id, $address, $brand, $model, $type);
        return $this->gateway->updateDevice($device);
    }

    public function addDevice(?int $id, ?int $address, string $brand, string $model, ?string $type)
    {
        $device = new Device($id, $address, $brand, $model, $type);
        return $this->gateway->insertDevice($device);
    }

    public function deleteDevice(int $deviceId)
    {
        return $this->gateway->deleteDevice($deviceId);
    }
}