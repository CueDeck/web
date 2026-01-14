<?php
namespace gateways;

use config\Connection;
use PDO;

class ModeGateway extends Gateway
{

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getAllModes(int $idFixture): array
    {
        $query = "SELECT * FROM Mode where idFixture = :idFixture";
        $this->co->executeQuery($query, [':idFixture' => [$idFixture, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postMode(int $idFixture, string $name): string|bool
    {
        $query = "INSERT INTO Mode VALUES (null, :name, :idFixture)";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR],
         ':idFixture' => [$idFixture, PDO::PARAM_INT]]);
        return $this->getLastInsertedId();
    }

    public function putMode(int $idMode, string $name): void
    {
        $query = "UPDATE Mode SET name = :name WHERE id = :idMode";
        $this->co->executeQuery($query, 
        [':name' => [$name, PDO::PARAM_STR],
         ':idMode' => [$idMode, PDO::PARAM_INT]]);
    }

    public function deleteMode(int $idMode): void
    {
        $query = "DELETE FROM Mode WHERE id = :idMode";
        $this->co->executeQuery($query, [':idMode' => [$idMode, PDO::PARAM_INT]]);
    }
}