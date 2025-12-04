<?php
namespace gateways;

use config\Connection;
use PDO;

class FixtureGateway extends Gateway {

    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $idUser, int $offset, int $limit): array{
        $query = "SELECT * FROM Fixture WHERE idUser = :idUser
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':idUser' => [$idUser, PDO::PARAM_INT]
        ));
        return $this->co->getResults();
    }

    public function getById(int $idFixture): array {
        $query = "SELECT * FROM Fixture where id = :idFixture";
        $this->co->executeQuery($query, [':idFixture' => [$idFixture, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function getCount(int $idUser): int {
        $query = "SELECT COUNT(*) as count FROM Fixture WHERE idUser = :idUser";
        $this->co->executeQuery($query, [':idUser' => [$idUser, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function postFixture(int $idUser, array $fixture): string|bool {
        $query = "INSERT INTO Fixture VALUES (null, :name, :manufacturer, :reference, :idUser)";
        $this->co->executeQuery($query, 
        [':name' => [$fixture['name'], PDO::PARAM_STR],
         ':manufacturer' => [$fixture['manufacturer'], PDO::PARAM_STR],
         ':reference' => [$fixture['reference'], PDO::PARAM_STR],
         ':idUser' => [$idUser, PDO::PARAM_INT]]);
        return $this->getLastInsertedId();
    }

    public function putFixture(int $idFixture, array $fixture): void {
        $query = "UPDATE Fixture SET name = :name, manufacturer = :manufacturer, reference = :reference WHERE id = :idFixture";
        $this->co->executeQuery($query, 
        [':name' => [$fixture['name'], PDO::PARAM_STR],
         ':manufacturer' => [$fixture['manufacturer'], PDO::PARAM_STR],
         ':reference' => [$fixture['reference'], PDO::PARAM_STR],
         ':idFixture' => [$idFixture, PDO::PARAM_INT]]);
    }

    public function deleteFixture(int $idFixture): void {
        $query = "DELETE FROM Fixture WHERE id = :idFixture";
        $this->co->executeQuery($query, [':idFixture' => [$idFixture, PDO::PARAM_INT]]);
    }
}