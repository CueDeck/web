<?php

namespace gateways;

use config\Connection;
use entities\Config;
use PDO;

/**
 * @author Mathis COQUARD
 */

class ConfigGateway
{
    private $con;

    public function __construct(Connection $con)
    {
        $this->con = $con;
    }

    /**
     * @return array An array of configuration present in the DB
     */
    public function selectAll() : array
    {
        $query = "SELECT * FROM `Configuration`";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    /**
     * Implies that a verification was made before calling the function
     * @param Config $conf The config we want to add to the DB
     * @return bool If the insert was successfully done or not
     */
    public function insertConfig(Config $conf) : bool
    {
        $query = "INSERT INTO `Configuration` (scene, canal, value) VALUE (:scene, :canal, :value)";
        $parameters = [
            ':scene' => [$conf->getScene(), PDO::PARAM_INT],
            ':canal' => [$conf->getCanal(), PDO::PARAM_INT],
            ':value' => [$conf->getValue(), PDO::PARAM_INT],
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Implies that a verification was made before calling the function
     * @param int $scene The scene we want to delete to the DB
     * @return bool If delete was successfully done or not
     */
    public function deleteConfig(int $scene) : bool
    {
        $query = "DELETE FROM `Configuration` WHERE scene = :scene";
        $params = [':scene' => [$scene, PDO::PARAM_INT]];

        return $this->con->executeQuery($query, $params);
    }

    public function selectConfById(int $id) : array
    {
        $query = "SELECT * FROM `Configuration` WHERE scene = :id";
        $params = [':id' => [$id, PDO::PARAM_INT]];

        $this->con->executeQuery($query, $params);
        return $this->con->getResults();
    }

    public function upDateConf(Config $conf) : bool
    {
        $query = "UPDATE `Configuration` SET canal = :canal, value = :value WHERE scene = :scene";
        $params = [
            ':scene' => [$conf->getScene(), PDO::PARAM_INT],
            ':canal' => [$conf->getCanal(), PDO::PARAM_INT],
            ':value' => [$conf->getValue(), PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $params);

    }

}