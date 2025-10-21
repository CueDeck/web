<?php 
namespace gateways;

use config\Connection;
use PDO;

/**
 * @author Eliot CHIEZE
 */

class SceneGateway{
    private Connection $co;

    public function __construct(string $dsn, string $username, string $password){
        $this->co = new Connection($dsn, $username, $password);
    }

    public function insert(string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite): bool{
        $query = "INSERT INTO Scene values(NULL,:nom, :duree, :fadeIn, :fadeOut, :intensite, :date)";
        return $this->co->executeQuery($query, array(
            ':nom' => array($nom,PDO::PARAM_STR),
            ':duree' => array($duree,PDO::PARAM_INT),
            ':fadeIn' => array($fadeIn,PDO::PARAM_INT),
            ':fadeOut' => array($fadeOut,PDO::PARAM_INT),
            ':intensite' => array($intensite,PDO::PARAM_INT),
            ':date' => array($date,PDO::PARAM_STR)));
    }

    public function findByName(string $nom): array {
        $query = "SELECT * FROM Scene WHERE nom = :nom";
        $this->co->executeQuery($query, [':nom' => [$nom, PDO::PARAM_STR]]);
        return $this->co->getResults();
    }

    public function findById(int $id): array{
        $query = "SELECT * FROM Scene WHERE id = :id";
        $this->co->executeQuery($query, [':id' => [$id, PDO::PARAM_INT]]);
        return $this->co->getResults()[0];
    }

    public function update(int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite): bool {
        $query = "UPDATE Scene SET 
                    nom = :nom,
                    durée = :duree,
                    fadeIn = :fadeIn,
                    fadeOut = :fadeOut,
                    intensité = :intensite,
                    date = :date
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':nom'       => [$nom,       PDO::PARAM_STR],
            ':duree'     => [$duree,     PDO::PARAM_INT],
            ':fadeIn'    => [$fadeIn,    PDO::PARAM_INT],
            ':fadeOut'   => [$fadeOut,   PDO::PARAM_INT],
            ':intensite' => [$intensite, PDO::PARAM_INT],
            ':date'      => [$date,      PDO::PARAM_STR],
            ':id'        => [$id,        PDO::PARAM_INT]
        ]);
    }

    public function delete(int $id): bool {
        $query = "DELETE FROM Scene WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]
        ]);
    }

    public function getScenesByPage(int $offset, int $limit): array {
        $query = "SELECT * FROM Scene ORDER BY date DESC LIMIT :limit OFFSET :offset";
        $this->co->executeQuery($query, [
            ':limit' => [$limit, PDO::PARAM_INT],
            ':offset' => [$offset, PDO::PARAM_INT]]);
        return  $this->co->getResults();
    }

    public function getScenesCount(): int {
        $query = "SELECT COUNT(*) as total FROM Scene";
        $this->co->executeQuery($query);
        $row = $this->co->getResults()[0];
        return (int) $row['total'];
    }
}
