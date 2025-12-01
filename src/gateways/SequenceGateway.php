<?php
namespace gateways;

use config\Connection;
use PDO;

class SequenceGateway extends Gateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $userId, int $offset, int $limit): array{
        $query = "SELECT * FROM Sequence s
        JOIN User_sequence us on us.sequence_id = s.id
        WHERE us.user_id = :userId
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':userId' => [$userId, PDO::PARAM_INT]
        ));
        return $this->co->getResults();

    }

    public function post(array $sequence): bool{
        $query = "INSERT INTO Sequence VALUES (NULL, :nom, :dateCreation, :dateLastModif)";
        return $this->co->executeQuery($query, array(
            ':nom' => array($sequence['name'], PDO::PARAM_STR),
            ':dateCreation' => array($sequence['dateCreation'], PDO::PARAM_STR),
            ':dateLastModif' => array($sequence['dateLastModif'], PDO::PARAM_STR)
        ));

    }

    public function addToUser(int $idUser, int $idSequence): bool{
        $query = "INSERT INTO User_sequence VALUES (:userId, :sequenceId)";
        return $this->co->executeQuery($query, [
            ':userId' => [$idUser, PDO::PARAM_STR],
            ':sequenceId' => [$idSequence, PDO::PARAM_STR]]);
    }



    public function put(int $id, array $sequence): bool{
        $query = "UPDATE Sequence SET name = :name, dateCreation = :dateCreation, dateLastModif = :dateLastModif
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':name' => [$sequence['name'], PDO::PARAM_STR],
            ':dateCreation' => [$sequence['dateCreation'], PDO::PARAM_STR],
            ':dateLastModif' => [$sequence['dateLastModif'], PDO::PARAM_STR],
            ':id' => [$id, PDO::PARAM_INT]]);
    }

    public function delete(int $id): bool{
        $query = "DELETE FROM Sequence WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]]);
    }
}