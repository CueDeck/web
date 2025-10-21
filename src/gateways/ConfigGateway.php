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
        $query = "SELECT * FROM Configuration";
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
        $query = "INSERT INTO Configuration (scene, canal, value) VALUE (:scene, :canal, :value)";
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
    public function deleteConfig(int $scene, int $canal) : bool
    {
        $query = "DELETE FROM Configuration WHERE scene = :scene and canal = :canal";
        $params = [
            ':scene' => [$scene, PDO::PARAM_INT],
            ':canal' => [$canal, PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $params);
    }

    public function selectConfByIdAndPage(int $id, int $limitConf, int $offset) : array
    {
        $query = "SELECT * FROM Configuration WHERE scene = :id LIMIT :limit OFFSET :offset";
        $params = [
            ':id' => [$id, PDO::PARAM_INT],
            ':limit' => [$limitConf, PDO::PARAM_INT],
            ':offset' => [$offset, PDO::PARAM_INT],
        ];

        $this->con->executeQuery($query, $params);
        return $this->con->getResults();
    }

    public function upDateConf(Config $conf) : bool
    {
        $query = "UPDATE Configuration SET value = :value WHERE scene = :scene and canal = :canal";
        $params = [
            ':scene' => [$conf->getScene(), PDO::PARAM_INT],
            ':canal' => [$conf->getCanal(), PDO::PARAM_INT],
            ':value' => [$conf->getValue(), PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $params);

    }

    public function getConfCount(int $idScene): int {
        $query = "SELECT COUNT(*) as total FROM Configuration WHERE scene = :scene";
        $params = [ ':scene' => [$idScene, PDO::PARAM_INT]];

        $this->con->executeQuery($query, $params);
        $row = $this->con->getResults()[0];
        return (int) $row['total'];
    }

}