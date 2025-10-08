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

    public function addDevice(Device $device)
    {
        return $this->gateway->insertDevice($device);
    }

    public function deleteDevice(Device $device)
    {

    }
}