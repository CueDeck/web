<?php
namespace gateways;

use config\Connection;
use PDO;

class SequenceGateway extends Gateway
{

    private const ID_SPECTACLE = ":idSpectacle";
    private const ID_SEQUENCE = ":idSequence";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $query = "SELECT s.*, ss.place, ss.id as ssId FROM Sequence s
        JOIN Sequence_spectacle ss ON s.id = ss.idSequence
        WHERE ss.idSpectacle = :idSpectacle
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT],
        ));
        return $this->co->getResults();
    }

    public function getCount(int $idSpectacle): int
    {
        $query = "SELECT COUNT(*) as count FROM Sequence_spectacle WHERE idSpectacle = :idSpectacle";
        $this->co->executeQuery($query, [self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function getSequenceById(int $idSequence)
    {
        $query = "SELECT * FROM Sequence WHERE id = :idSequence";
        $this->co->executeQuery($query, [self::ID_SEQUENCE => [$idSequence, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return $result ? $result[0] : null;
    }

    // Todo : add sequenceSpectacle gestion with place
    /*public function postSequence(int $idSpectacle, array $sequence): string|bool
    {
        $query = "INSERT INTO Sequence VALUES (null, :name, :dateCreation, :dateLastModif)";
        $this->co->executeQuery($query, [
            ':name' => [$sequence['name'], PDO::PARAM_STR],
            ':dateCreation' => [$sequence['dateCreation'], PDO::PARAM_STR],
            ':dateLastModif' => [$sequence['dateLastModif'], PDO::PARAM_STR]
        ]);
        return $this->getLastInsertedId();
    }*/

    public function putSequence(int $idSequence, array $sequence): void
    {
        $query = "UPDATE Sequence SET name = :name, dateLastModif = :dateLastModif WHERE id = :idSequence";
        $this->co->executeQuery($query, [
            ':name' => [$sequence['name'], PDO::PARAM_STR],
            ':dateLastModif' => [$sequence['dateLastModif'], PDO::PARAM_STR],
            self::ID_SEQUENCE => [$idSequence, PDO::PARAM_INT],
        ]);
    }

    public function deleteSequence(int $idSequence): void
    {
        $query = "DELETE FROM Sequence WHERE id = :idSequence";
        $this->co->executeQuery($query, [self::ID_SEQUENCE => [$idSequence, PDO::PARAM_INT]]);
    }

    public function postSpectacleSequence(int $idSpectacle, int $idSequence, int $place): void
    {
        $query = "INSERT INTO Sequence_spectacle VALUES (null, :place, :idSequence, :idSpectacle)";
        $this->co->executeQuery($query, [
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT],
            self::ID_SEQUENCE => [$idSequence, PDO::PARAM_INT],
            ':place' => [$place, PDO::PARAM_INT],
        ]);
    }

    public function updateSequencePlaceInSpectacle(int $idSequence, int $place): void
    {
        $query = "UPDATE Sequence_spectacle SET place = :place WHERE id = :idSequence";
        $this->co->executeQuery($query, [
            ':place' => [$place, PDO::PARAM_INT],
            self::ID_SEQUENCE => [$idSequence, PDO::PARAM_INT],
        ]);
    }

}
