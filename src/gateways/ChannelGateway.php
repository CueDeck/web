<?php
namespace gateways;

use config\Connection;
use PDO;

class FixtureGateway extends Gateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $fixtureId, int $offset, int $limit): array{
        $query = "SELECT * FROM Channel 
        WHERE fixtureId = :fixtureId
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':fixtureId' => [$fixtureId, PDO::PARAM_INT]
        ));
        return $this->co->getResults();

    }

    public function post(array $channel): bool{
        $query = "INSERT INTO Channel VALUES (:fixtureId, :numChannel, :type, :isTechnical)";
        return $this->co->executeQuery($query, array(
            ':fixtureId' => array($channel['fixtureId'], PDO::PARAM_INT),
            ':numChannel' => array($channel['numChannel'], PDO::PARAM_INT),
            ':type' => array($channel['type'], PDO::PARAM_STR),
            ':isTechnical' => array($channel['isTechnical'], PDO::PARAM_BOOL)
        ));

    }

    public function put(int $fixtureId, int $numChannel, array $channel): bool{
        $query = "UPDATE Channel SET type = :type, isTechnical = :istechnical
                WHERE fixtureId = :fixtureId and numChannel = :numChannel";
        return $this->co->executeQuery($query, [
            ':type' => array($channel['type'], PDO::PARAM_STR),
            ':isTechnical' => array($channel['isTechnical'], PDO::PARAM_BOOL),
            ':fixtureId' => array($fixtureId, PDO::PARAM_INT),
            ':numChannel' => array($numChannel, PDO::PARAM_INT)]);
    }

    public function delete(int $fixtureId, int $numChannel): bool{
        $query = "DELETE FROM Channel WHERE fixtureId = :fixtureId and numChannel = :numChannel";
        return $this->co->executeQuery($query, [
            ':fixtureId' => [$fixtureId, PDO::PARAM_INT],
            ':numChannel' => [$numChannel, PDO::PARAM_INT]]);
    }
}