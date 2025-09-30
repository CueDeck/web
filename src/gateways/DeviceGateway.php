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
        $devices = [];

        if ($this->con->executeQuery($query))
        {
            $result = $this->con->getResults();

            foreach ($result as $value)
            {
                $devices[] = new Device(
                    $value['id'],
                    $value['address'],
                    $value['brand'],
                    $value['model']
                );
            }

            return $devices;
        }
    }

    /**
     * Implies that a verification was made before calling the function
     * @param Device $device The device we want to add to the DB
     * @return bool If the insert was successfully done or not
     */
    public function insertDevice(Device $device) {
        $query = "INSERT INTO `Device` (id, model, brand, address) VALUES (:id, :model, :brand, :address)";
        $parameters = [
            ':id' => [$device->getId(), PDO::PARAM_STR],
            ':model' => [$device->getModel(), PDO::PARAM_STR],
            ':brand' => [$device->getBrand(), PDO::PARAM_STR],
            ':address' => [$device->getAddress(), PDO::PARAM_INT],
        ];

        return $this->con->executeQuery($query, $parameters);
    }
}