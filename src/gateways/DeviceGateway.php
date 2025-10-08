<?php

namespace gateways;

use config\Connection;
use entities\Device;
use PDO;

/**
 * @author Gabriel COUDEL-KOUMBA
 */
class DeviceGateway
{
    private Connection $con;

    public function __construct(Connection $con) { $this->con = $con; }

    /**
     * @return array An array of devices present in the DB
     */
    public function selectAll() : array
    {
        $query = "SELECT * FROM `Device`";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    public function selectDevice(string $request)
    {
        $query = "SElECT * FROM `Device` WHERE ";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    /**
     * Implies that a verification was made before calling the function
     * @param Device $device The device we want to add to the DB
     * @return bool If the insert was successfully done or not
     */
    public function insertDevice(Device $device) {
        $query = "INSERT INTO `Device`(`id`, `model`, `brand`, `type`, `address`) VALUES (:id, :model, :brand, :type, :address)";
        $parameters = [
            'id' => [$device->getId(), PDO::PARAM_NULL],
            ':model' => [$device->getModel(), PDO::PARAM_STR],
            ':brand' => [$device->getBrand(), PDO::PARAM_STR],
            ':type' => [$device->getType(), $device->getType() == null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':address' => [$device->getAddress(), $device->getType() == null ? PDO::PARAM_NULL : PDO::PARAM_INT],
        ];

        $this->con->executeQuery($query, $parameters);
        return $this->con->lastInsertId();
    }

    public function deleteDevice(Device $device) {

    }
}