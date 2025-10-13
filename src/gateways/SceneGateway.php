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

    public function findByName(string $nom): ?array {
        $query = "SELECT * FROM Scene WHERE nom = :nom";
        $this->co->executeQuery($query, [':nom' => [$nom, PDO::PARAM_STR]]);
        $rows = $this->co->getResults();
        if (empty($rows)) return null;

        $scenes = [];
        foreach ($rows as $row) {
            $scene = new Scene( $row['id'], $row['nom'],$row['date'],$row['dureé'],$row['fadeIn'],$row['fadeOut'],$row['intensité']);
            $scenes[] = $scene;
        }
        return $scenes;
    }

    public function findById(int $id): ?Scene {
        $query = "SELECT * FROM Scene WHERE id = :id";
        $this->co->executeQuery($query, [':id' => [$id, PDO::PARAM_INT]]);
        $rows = $this->co->getResults();
        if (empty($rows)) return null;

        return new Scene( $rows[0]['id'], $rows[0]['nom'],$rows[0]['date'],$rows[0]['durée'],$rows[0]['fadeIn'],$rows[0]['fadeOut'],$rows[0]['intensité']);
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
                    durée = :duree,
                    fadeIn = :fadeIn,
                    fadeOut = :fadeOut,
                    intensité = :intensite,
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

    public function getScenesByPage(int $offset, int $limit): array {
        $query = "SELECT * FROM scenes ORDER BY date DESC LIMIT :limit OFFSET :offset";
        $this->co->executeQuery($query, [
            ':limit' => [$limit, \PDO::PARAM_INT],
            ':offset' => [$offset, \PDO::PARAM_INT]]);
        $rows = $this->co->getResults();
        $scenes = [];
        foreach ($rows as $row) {
            $scene = new Scene($row['id'], $row['nom'],$row['date'],$row['durée'],$row['fadeIn'],$row['fadeOut'],$row['intensité']);
            $scenes[] = $scene;
        }
        return $scenes;

        
    }

    public function getScenesCount(): int {
        $$query = "SELECT COUNT(*) as total FROM scenes";
        $this->co->executeQuery($query);
        $row = $this->co->getResults()[0];
        return (int) $row['total'];
    }
}
?>