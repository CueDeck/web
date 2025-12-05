<?php
namespace gateways;

use config\Connection;
use PDO;

class SceneGateway extends Gateway {
    public function __construct(Connection $co){
        parent::__construct($co);
    }
    
    public function getPaginated(int $idSpectacle, int $offset, int $limit): array {
        $query = "SELECT * FROM Scene WHERE idSpectacle = :idSpectacle
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
        ));
        return $this->co->getResults();
    }

    public function getCount(int $idSpectacle): int {
        $query = "SELECT COUNT(*) as count FROM Scene WHERE idSpectacle = :idSpectacle";
        $this->co->executeQuery($query, [':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function postScene(int $idSpectacle, array $scene): string|bool {
        $query = "INSERT INTO Scene VALUES (null, :name, :time, :fadeIn, :fadeOut, :intensity, :date, :idSpectacle)";
        $this->co->executeQuery($query, 
        [':name' => [$scene['name'], PDO::PARAM_STR],
            ':time' => [$scene['time'], PDO::PARAM_INT],
            ':fadeIn' => [$scene['fadeIn'], PDO::PARAM_INT],
            ':fadeOut' => [$scene['fadeOut'], PDO::PARAM_INT],
            ':intensity' => [$scene['intensity'], PDO::PARAM_INT],
            ':date' => [$scene['date'], PDO::PARAM_STR],
            ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]]);
        return $this->getLastInsertedId();
    }

    public function putScene(int $idScene, array $scene): void {
        $query = "UPDATE Scene SET name = :name, time = :time, fadeIn = :fadeIn, fadeOut = :fadeOut, intensity = :intensity, date = :date WHERE id = :idScene";
        $this->co->executeQuery($query, 
        [':name' => [$scene['name'], PDO::PARAM_STR],
            ':time' => [$scene['time'], PDO::PARAM_INT],
            ':fadeIn' => [$scene['fadeIn'], PDO::PARAM_INT],
            ':fadeOut' => [$scene['fadeOut'], PDO::PARAM_INT],
            ':intensity' => [$scene['intensity'], PDO::PARAM_INT],
            ':date' => [$scene['date'], PDO::PARAM_STR],
            ':idScene' => [$idScene, PDO::PARAM_INT]]);
    }

    public function deleteScene(int $idScene): void {
        $query = "DELETE FROM Scene WHERE id = :idScene";
        $this->co->executeQuery($query, [':idScene' => [$idScene, PDO::PARAM_INT]]);
    }
}
