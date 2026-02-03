<?php
namespace gateways;

use config\Connection;
use PDO;

class SpectacleGateway extends Gateway
{

    private const ID_SPECTACLE = ":idSpectacle";
    private const ID_USER = ":idUser";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getAllSpectacles(int $idUser, int $index, int $count): array
    {
        $query = "SELECT * FROM Spectacle s
        JOIN UserSpectacle us ON s.id = us.idSpectacle and us.idUser = :idUser
        LIMIT :count OFFSET :index";
        $this->co->executeQuery($query, [self::ID_USER => [$idUser, PDO::PARAM_INT],
                                         ':index' => [$index, PDO::PARAM_INT],
                                         ':count' => [$count, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function getCount(int $idUser): int
    {
        $query = "SELECT COUNT(*) as count FROM Spectacle s
                  JOIN UserSpectacle us ON s.id = us.idSpectacle and us.idUser = :idUser";
        $this->co->executeQuery($query, [self::ID_USER => [$idUser, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function getSpectacleById(int $idSpectacle): array
    {
        $query = "SELECT * FROM Spectacle where id = :idSpectacle";
        $this->co->executeQuery($query, [self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postSpectacle(string $name): string|bool
    {
        $query = "INSERT INTO Spectacle VALUES (null, :name)";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR]]);
        return $this->getLastInsertedId();
    }

    public function postUserSpectacle(int $idUser, int $idSpectacle): void
    {
        $query = "INSERT INTO UserSpectacle VALUES (:idUser, :idSpectacle)";
        $this->co->executeQuery($query, 
        [self::ID_USER => [$idUser, PDO::PARAM_INT],
         self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
    }

    public function deleteSpectacle(int $idSpectacle): void
    {
        $query = "DELETE FROM Spectacle WHERE id = :idSpectacle";
        $this->co->executeQuery($query, [self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
    }

    public function putSpectacle(int $idSpectacle, string $name): void
    {
        $query = "UPDATE Spectacle SET name = :name WHERE id = :idSpectacle";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR],
         self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
    }
}