<?php
namespace gateways;

use config\Connection;
use PDO;

class FixtureGateway extends Gateway
{

    private const ID_USER = ":idUser";
    private const ID_FIXTURE = ":idFixture";
    private const ID_SPECTACLE = ":idSpectacle";
    private const ID_SCENE = ":idScene";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getPaginated(int $idUser, int $offset, int $limit): array
    {
        $query = "SELECT f.* FROM Fixture f
        JOIN UserFixture uf ON f.id = uf.idFixture and uf.idUser = :idUser
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            self::ID_USER => [$idUser, PDO::PARAM_INT]
        ));
        return $this->co->getResults();
    }

    public function getById(int $idFixture): array
    {
        $query = "SELECT * FROM Fixture where id = :idFixture";
        $this->co->executeQuery($query, [':idFixture' => [$idFixture, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function getCount(int $idUser): int
    {
        $query = "SELECT COUNT(*) as count FROM Fixture f
                  JOIN UserFixture uf ON f.id = uf.idFixture and uf.idUser = :idUser";
        $this->co->executeQuery($query, [':idUser' => [$idUser, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function getFixturesBySpectacleId(int $idSpectacle): array
    {
        $query = "SELECT sf.id, f.name, f.manufacturer, f.reference, m.name as mName, sf.address FROM Fixture f
                    JOIN Mode m ON f.id = m.idFixture
                    JOIN SpectacleFixture sf ON m.id = sf.idMode and sf.idSpectacle = :idSpectacle
                    JOIN UserFixture uf ON f.id = uf.idFixture";
        $this->co->executeQuery($query, [
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]
        ]);
        return $this->co->getResults();
    }

    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        $query = "SELECT sf.id, f.name, f.manufacturer, f.reference, m.id as mId, m.name as mName, sf.address
                  FROM Fixture f
                  JOIN Mode m ON f.id = m.idFixture
                  JOIN SpectacleFixture sf ON m.id = sf.idMode and sf.idSpectacle = :idSpectacle
                  WHERE NOT EXISTS (
                        SELECT sf2.idSpectacleFixture
                        FROM Scene_spectacleFixture sf2
                        WHERE sf2.idScene = :idScene and sf2.idSpectacleFixture = sf.id)";
        $this->co->executeQuery($query, [
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT],
            self::ID_SCENE => [$idScene, PDO::PARAM_INT]
        ]);
        return $this->co->getResults();
    }

    public function getFixtureInScene(int $idScene): array
    {
        $query = "SELECT sf.id, f.name, f.manufacturer, f.reference, m.id as mId, m.name as mName, sf.address
                  FROM Fixture f
                  JOIN Mode m ON f.id = m.idFixture
                  JOIN SpectacleFixture sf ON m.id = sf.idMode
                  JOIN Scene_spectacleFixture ssf ON sf.id = ssf.idSpectacleFixture and ssf.idScene = :idScene";
        $this->co->executeQuery($query, [
            self::ID_SCENE => [$idScene, PDO::PARAM_INT]
        ]);
        return $this->co->getResults();
    }

    public function postFixture(array $fixture): string|bool
    {
        $query = "INSERT INTO Fixture VALUES (null, :name, :manufacturer, :reference)";
        $this->co->executeQuery($query, [
            ':name' => [$fixture['name'], PDO::PARAM_STR],
            ':manufacturer' => [$fixture['manufacturer'], PDO::PARAM_STR],
            ':reference' => [$fixture['reference'], PDO::PARAM_STR]
        ]);
        return $this->getLastInsertedId();
    }

    public function postUserFixture(int $idUser, int $idFixture): void
    {
        $query = "INSERT INTO UserFixture VALUES (:idUser, :idFixture)";
        $this->co->executeQuery($query, [
            self::ID_USER => [$idUser, PDO::PARAM_INT],
            self::ID_FIXTURE => [$idFixture, PDO::PARAM_INT]
        ]);
    }

    public function putFixture(int $idFixture, array $fixture): void
    {
        $query = "UPDATE Fixture SET name = :name, manufacturer = :manufacturer, reference = :reference
                WHERE id = :idFixture";
        $this->co->executeQuery($query, [
            ':name' => [$fixture['name'], PDO::PARAM_STR],
            ':manufacturer' => [$fixture['manufacturer'], PDO::PARAM_STR],
            ':reference' => [$fixture['reference'], PDO::PARAM_STR],
            self::ID_FIXTURE => [$idFixture, PDO::PARAM_INT]
        ]);
    }

    public function deleteFixture(int $idFixture): void
    {
        $query = "DELETE FROM Fixture WHERE id = :idFixture";
        $this->co->executeQuery($query, [self::ID_FIXTURE => [$idFixture, PDO::PARAM_INT]]);
    }

    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): string|bool
    {
        $query = "INSERT INTO SpectacleFixture VALUES (null, :address, :idMode, :idSpectacle)";
        $this->co->executeQuery($query, [
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT],
            ':idMode' => [$idMode, PDO::PARAM_INT],
            ':address' => [$address, PDO::PARAM_INT]
        ]);
        return $this->getLastInsertedId();
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $query = "DELETE FROM SpectacleFixture
                  WHERE id = :idFixture";
        $this->co->executeQuery($query, [self::ID_FIXTURE => [$idFixture, PDO::PARAM_INT]]);
    }

    public function postFixtureToScene(int $idScene, int $idFixture): string|bool
    {
        $query = "INSERT INTO Scene_spectacleFixture VALUES (:idFixture, :idScene)";
        $this->co->executeQuery($query, [
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            self::ID_FIXTURE => [$idFixture, PDO::PARAM_INT]
        ]);
        return $this->getLastInsertedId();
    }

    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void
    {
        $query = "DELETE FROM Scene_spectacleFixture
                  WHERE idScene = :idScene AND idSpectacleFixture = :idSpectacleFixture";
        $this->co->executeQuery($query, [
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            ':idSpectacleFixture' => [$idSpectacleFixture, PDO::PARAM_INT]
        ]);
    }

    public function getValuesConfigSpectacleFixture(int $idSpectacleFixture): array
    {
        $query = "SELECT sf.address, c.numChannel, sfc.value FROM SpectacleFixture sf
        JOIN SpectacleFixtureConfiguration sfc ON sf.id = sfc.idSpectacleFixture
        JOIN Channel c on c.id = sfc.idChannel
        WHERE sf.id = :idSpectacleFixture";
        $this->co->executeQuery($query, [':idSpectacleFixture' => [$idSpectacleFixture, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }
}
