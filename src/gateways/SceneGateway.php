<?php 
namespace gateways;

use config\Connection;
use entities\Scene;
use PDO;

/**
 * @author Eliot CHIEZE
 */

class SceneGateway{
    private Connection $co;

    public function __construct(string $dsn, string $username, string $password){
        $this->co = new Connection($dsn, $username, $password);
    }

    public function insert(Scene $scene): bool{
        $query = "INSERT INTO Scene values(NULL,:nom, :duree, :fadeIn, :fadeOut, :intensite, :date)";
        return $this->co->executeQuery($query, array(
            ':nom' => array($scene->getNom(),PDO::PARAM_STR),
            ':duree' => array($scene->getDurée(),PDO::PARAM_INT),
            ':fadeIn' => array($scene->getFadeIn(),PDO::PARAM_INT),
            ':fadeOut' => array($scene->getFadeOut(),PDO::PARAM_INT),
            ':intensite' => array($scene->getIntensité(),PDO::PARAM_INT),
            ':date' => array($scene->getDate(),PDO::PARAM_STR)));
    }

    public function findByName(int $nom): ?array {
        $query = "SELECT * FROM Scene WHERE nom = :nom";
        $this->co->executeQuery($query, [':nom' => [$nom, PDO::PARAM_STR]]);
        $rows = $this->co->getResults();
        if (empty($rows)) return null;

        $scenes = [];
        foreach ($rows as $row) {
            $scene = new Scene( $row['id'], $row['nom'],$row['date'],$row['duree'],$row['fadeIn'],$row['fadeOut'],$row['intensite']);
            $scenes[] = $scene;
        }
        return $scenes;
    }

    public function findAll(): array {
        $query = "SELECT * FROM Scene";
        $this->co->executeQuery($query);
        $rows = $this->co->getResults();
        $scenes = [];
        foreach ($rows as $row) {
            $scene = new Scene($row['id'], $row['nom'],$row['date'],$row['durée'],$row['fadeIn'],$row['fadeOut'],$row['intensité']);
            $scenes[] = $scene;
        }
        return $scenes;
    }

    public function update(Scene $scene): bool {
        $query = "UPDATE Scene SET 
                    nom = :nom,
                    duree = :duree,
                    fadeIn = :fadeIn,
                    fadeOut = :fadeOut,
                    intensite = :intensite,
                    date = :date
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':nom'       => [$scene->getNom(),       PDO::PARAM_STR],
            ':duree'     => [$scene->getDurée(),     PDO::PARAM_INT],
            ':fadeIn'    => [$scene->getFadeIn(),    PDO::PARAM_INT],
            ':fadeOut'   => [$scene->getFadeOut(),   PDO::PARAM_INT],
            ':intensite' => [$scene->getIntensité(), PDO::PARAM_INT],
            ':date'      => [$scene->getDate(),      PDO::PARAM_STR],
            ':id'        => [$scene->getId(), PDO::PARAM_INT]
        ]);
    }

    public function delete(int $id): bool {
        $query = "DELETE FROM Scene WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]
        ]);
    }
}
?>