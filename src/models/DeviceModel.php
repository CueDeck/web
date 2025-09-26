<?php

namespace Model;

use Gateway\DeviceGateway;

/**
 * @author Gabriel COUDEL-KOUMBA
 */
class DeviceModel
{
    private $gateway;

    public function __construct() { $this->gateway = new DeviceGateway(); }

    public function getAllDevices() { return $this->gateway->selectAll(); }
}