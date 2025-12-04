<?php
namespace gateways;

use config\Connection;
use PDO;

class SpectacleGateway extends Gateway {

    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getAllSpectacles(int $idUser): array {
        $query = "SELECT * FROM Spectacle where idUser = :idUser";
        $this->co->executeQuery($query, [':idUser' => [$idUser, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function getSpectacleById(int $idSpectacle): array {
        $query = "SELECT * FROM Spectacle where id = :idSpectacle";
        $this->co->executeQuery($query, [':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postSpectacle(int $idUser, string $name): string|bool {
        $query = "INSERT INTO Spectacle VALUES (null, :name, :idUser)";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR],
         ':idUser' => [$idUser, PDO::PARAM_INT]]);
        return $this->getLastInsertedId();
    }

    public function deleteSpectacle(int $idSpectacle): void {
        $query = "DELETE FROM Spectacle WHERE id = :idSpectacle";
        $this->co->executeQuery($query, [':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]]);
    }

    public function putSpectacle(int $idSpectacle, string $name): void {
        $query = "UPDATE Spectacle SET name = :name WHERE id = :idSpectacle";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR],
         ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]]);
    }
}