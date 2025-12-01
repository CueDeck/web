<?php
namespace gateways;

use config\Connection;
use PDO;

class SceneGateway extends Gateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $userId, int $offset, int $limit): array{
        $query = "SELECT * FROM Scene s
        JOIN User_scene us on us.scene_id = s.id
        WHERE us.user_id = :userId
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':userId' => [$userId, PDO::PARAM_INT]
        ));
        return $this->co->getResults();

    }

    public function post(array $scene): bool{
        $query = "INSERT INTO Scene VALUES (NULL, :name, :duree, :fadeIn, :fadeOut, :intensite, :date)";
        return $this->co->executeQuery($query, array(
            ':name' => array($scene['name'], PDO::PARAM_STR),
            ':duree' => array($scene['duree'], PDO::PARAM_INT),
            ':fadeIn' => array($scene['fadeIn'], PDO::PARAM_INT),
            ':fadeOut' => array($scene['fadeOut'], PDO::PARAM_INT),
            ':intensite' => array($scene['intensite'], PDO::PARAM_INT),
            ':date' => array($scene['date'], PDO::PARAM_STR)));

    }

    public function addToUser(int $idUser, int $idScene): bool{
        $query = "INSERT INTO User_scene VALUES (:userId, :sceneId)";
        return $this->co->executeQuery($query, [
            ':userId' => [$idUser, PDO::PARAM_STR],
            ':sceneId' => [$idScene, PDO::PARAM_STR]]);
    }



    public function put(int $id, array $scene): bool{
        $query = "UPDATE Scene SET nom = :name, duree = :duree, fadeInt = :fadeIn, fadeOut = :fadeout, intensite = :intensite, date = :date
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT],
            ':name' => array($scene['name'], PDO::PARAM_STR),
            ':duree' => array($scene['duree'], PDO::PARAM_INT),
            ':fadeIn' => array($scene['fadeIn'], PDO::PARAM_INT),
            ':fadeOut' => array($scene['fadeOut'], PDO::PARAM_INT),
            ':intensite' => array($scene['intensite'], PDO::PARAM_INT),
            ':date' => array($scene['date'], PDO::PARAM_STR)]);
    }

    public function delete(int $id): bool{
        $query = "DELETE FROM Scene WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]]);
    }
}