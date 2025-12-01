<?php
namespace gateways;

use config\Connection;
use PDO;

class FixtureGateway extends Gateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $userId, int $offset, int $limit): array{
        $query = "SELECT * FROM Fixture f
        JOIN Appartenir app on app.fixtureId = f.id
        WHERE app.userId = :userId
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':userId' => [$userId, PDO::PARAM_INT]
        ));
        return $this->co->getResults();

    }

    public function post(array $fixture): bool{
        $query = "INSERT INTO Fixture VALUES (NULL, :model, :brand, :type, :address, :name)";
        return $this->co->executeQuery($query, array(
            ':model' => array($fixture['model'], PDO::PARAM_STR),
            ':brand' => array($fixture['brand'], PDO::PARAM_STR),
            ':type' => array($fixture['type'], PDO::PARAM_STR),
            ':address' => array($fixture['address'], PDO::PARAM_INT),
            ':name' => array($fixture['name'], PDO::PARAM_STR)

        ));

    }

    public function addToUser(int $idUser, int $idFixture): bool{
        $query = "INSERT INTO Appartenir VALUES (:userId, :fixtureId)";
        return $this->co->executeQuery($query, [
            ':userId' => [$idUser, PDO::PARAM_STR],
            ':fixtureId' => [$idFixture, PDO::PARAM_STR]]);
    }



    public function put(int $id, array $fixture): bool{
        $query = "UPDATE Fixture SET model = :model, brand = :brand, type = :type, address = :address, name = :name
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':model' => array($fixture['model'], PDO::PARAM_STR),
            ':brand' => array($fixture['brand'], PDO::PARAM_STR),
            ':type' => array($fixture['type'], PDO::PARAM_STR),
            ':address' => array($fixture['address'], PDO::PARAM_INT),
            ':name' => array($fixture['name'], PDO::PARAM_STR),
            ':id' => [$id, PDO::PARAM_INT]]);
    }

    public function delete(int $id): bool{
        $query = "DELETE FROM Fixture WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]]);
    }
}