<?php

namespace gateways;

use config\Connection;
use PDO;

/**
 * @author Gabriel COUDEL-KOUMBA
 */
class DeviceGateway
{
    private Connection $con;

    public function __construct(Connection $con) { $this->con = $con; }

    /**
     * @return array An array of all the devices present in the DB
     */
    public function selectAll() : array
    {
        $query = "SELECT * FROM `Device`";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    /**
     * @param $arg string The brand or model researched
     * @return array An array of corresponding devices or an empty array
     */
    public function searchDevice($arg): array
    {
        $query = "SELECT * FROM `Device` WHERE model=:arg OR brand=:arg";
        $this->con->executeQuery($query, [
            ':arg' => [$arg, PDO::PARAM_STR]
        ]);
        return $this->con->getResults();
    }

    /**
     * @param int $offset The offset by the page and the limit
     * @param int $limit The limit per pages
     * @return array
     */
    public function selectDevicesByPage(int $offset, int $limit): array
    {
        $query = "SELECT * FROM `Device` ORDER BY id LIMIT :limit OFFSET :offset";
        $this->con->executeQuery($query, [
            ':limit' => [$limit, PDO::PARAM_INT],
            ':offset' => [$offset, PDO::PARAM_INT]]);
        return $this->con->getResults();
    }

    /**
     * @return int The total number of devices in the DB
     */
    public function getNbDevices() : int{
        $query = "SELECT COUNT(*) as total FROM `Device`";
        $this->con->executeQuery($query);
        $result = $this->con->getResults()[0];
        return (int) $result['total'];

    }

    /**
     * Check if the device id's present in the DB prior to calling this function
     * @param int $id the device id
     * @return array returns all the infos of a specific device
     */
    public function selectById(int $id): array
    {
        $query = "SELECT * FROM `Device` WHERE id = :id";
        $parameters = [':id' => [$id, PDO::PARAM_INT]];

        $this->con->executeQuery($query, $parameters);
        return $this->con->getResults();
    }

    /**
     * @param Device $device the device we want to update
     * @return bool if the query was executed
     */
    public function updateDevice(?int $id, ?int $address, string $brand, string $model, ?string $type): bool
    {
        $query = "UPDATE `Device` SET model = :model, brand = :brand, type = :type, address = :address WHERE id = :id";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT],
            ':model'   => [$model, PDO::PARAM_STR],
            ':brand'   => [$brand, PDO::PARAM_STR],
            ':type'    => [$type, $type ? PDO::PARAM_STR : PDO::PARAM_NULL],
            ':address' => [$address, $address ? PDO::PARAM_INT : PDO::PARAM_NULL],
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Implies that a verification was made before calling the function
     * @param Device $device The device we want to add to the DB
     * @return bool If the insert was successfully done or not
     */
    public function insertDevice(?int $address, string $brand, string $model, ?string $type) {
        $query = "INSERT INTO `Device`(`model`, `brand`, `type`, `address`) VALUES (:model, :brand, :type, :address)";
        $parameters = [
            ':model' => [$model, PDO::PARAM_STR],
            ':brand' => [$brand, PDO::PARAM_STR],
            ':type' => [$type, $type == null ? PDO::PARAM_NULL : PDO::PARAM_STR],
            ':address' => [$address, $address == null ? PDO::PARAM_NULL : PDO::PARAM_INT],
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * @param int $deviceId the if of the device we want to delete
     * @return bool if the query was executed
     */
    public function deleteDevice(int $deviceId) {
        $query = "DELETE FROM `Device` WHERE id = :id";
        $parameters = [
            ':id' => [$deviceId, PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    public function getLastInsertedId() {
        return $this->con->lastInsertId();
    }
}