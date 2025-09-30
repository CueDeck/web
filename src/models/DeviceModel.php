<?php

namespace models;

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
        return $this->gateway->selectAll(); 
    }
}