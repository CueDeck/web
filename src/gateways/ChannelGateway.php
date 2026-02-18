<?php
namespace gateways;

use config\Connection;
use PDO;

class ChannelGateway extends Gateway
{

    private const ID_SCENE = ":idScene";
    private const ID_CHANNEL = ":idChannel";
    private const VALUE = ":value";
    private const ID_SPECTACLE_FIXTURE = ":idSpectacleFixture";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getAllChannels(int $idMode): array
    {
        $query = "SELECT * FROM Channel where idMode = :idMode";
        $this->co->executeQuery($query, [':idMode' => [$idMode, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postChannel(int $idMode, array $channel): string|bool
    {
        $query = "INSERT INTO Channel VALUES (null, :type, :isTechnical, :numChannel, :idMode)";
        $this->co->executeQuery($query, [
            ':type' => [$channel['type'], PDO::PARAM_STR],
            ':isTechnical' => [$channel['isTechnical'] ?? 0, PDO::PARAM_BOOL],
            ':numChannel' => [$channel['numChannel'], PDO::PARAM_INT],
            ':idMode' => [$idMode, PDO::PARAM_INT]
        ]);
        return $this->getLastInsertedId();
    }

    public function postConfig(int $idScene, array $channel): void
    {
        $query = "INSERT INTO Configuration VALUES (:idScene, :idChannel, 0)";
        $this->co->executeQuery($query, [
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            self::ID_CHANNEL => [$channel['id'], PDO::PARAM_INT]
        ]);
    }


    public function deleteConfigBySpectacleFixture(int $idScene, int $idSpectacleFixture): void
    {
        $query = "DELETE FROM Configuration
                  WHERE idScene = :idScene AND idChannel IN (
                      SELECT c.id FROM Channel c
                      JOIN Mode m ON c.idMode = m.id
                      JOIN SpectacleFixture sf ON m.id = sf.idMode
                      WHERE sf.id = :idSpectacleFixture
                  )";
        $this->co->executeQuery($query, [
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            ':idSpectacleFixture' => [$idSpectacleFixture, PDO::PARAM_INT]
        ]);
    }

    public function putChannel(int $idChannel, array $channel): void
    {
        $query = "UPDATE Channel SET type = :type, isTechnical = :isTechnical, numChannel = :numChannel
            WHERE id = :idChannel";
        $this->co->executeQuery($query, [
            ':type' => [$channel['type'], PDO::PARAM_STR],
            ':isTechnical' => [$channel['isTechnical'], PDO::PARAM_BOOL],
            ':numChannel' => [$channel['numChannel'], PDO::PARAM_INT],
            self::ID_CHANNEL => [$idChannel, PDO::PARAM_INT]
        ]);
    }

    public function deleteChannel(int $idChannel): void
    {
        $query = "DELETE FROM Channel WHERE id = :idChannel";
        $this->co->executeQuery($query, [self::ID_CHANNEL => [$idChannel, PDO::PARAM_INT]]);
    }

    public function updateConfig(int $idScene, int $idChannel, int $value): void
    {
        $query = "UPDATE Configuration SET value = :value WHERE idScene = :idScene AND idChannel = :idChannel";
        $this->co->executeQuery($query, [
            self::VALUE => [$value, PDO::PARAM_INT],
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            self::ID_CHANNEL => [$idChannel, PDO::PARAM_INT]
        ]);
    }

    public function getSpectacleFixtureConfig(int $idSpectacleFixture): array
    {
        $query = "SELECT c.*, sfc.value FROM Channel c
                  JOIN Mode m ON c.idMode = m.id
                  JOIN SpectacleFixtureConfiguration sfc ON c.id = sfc.idChannel
                  WHERE sfc.idSpectacleFixture = :idSpectacleFixture";
        $this->co->executeQuery($query, [self::ID_SPECTACLE_FIXTURE => [$idSpectacleFixture, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postConfigSpectacleFixture(int $idSpectacleFixture, int $idChannel, int $value): void
    {
        $query = "INSERT INTO SpectacleFixtureConfiguration VALUES (:idSpectacleFixture, :idChannel, :value)";
        $this->co->executeQuery($query, [
            self::ID_SPECTACLE_FIXTURE => [$idSpectacleFixture, PDO::PARAM_INT],
            self::ID_CHANNEL => [$idChannel, PDO::PARAM_INT],
            self::VALUE => [$value, PDO::PARAM_INT]
        ]);
    }

    public function updateConfigSpectacleFixture(int $idSpectacleFixture, int $idChannel, int $value): void
    {
        $query = "UPDATE SpectacleFixtureConfiguration SET value = :value
                  WHERE idSpectacleFixture = :idSpectacleFixture AND idChannel = :idChannel";
        $this->co->executeQuery($query, [
            self::VALUE => [$value, PDO::PARAM_INT],
            self::ID_SPECTACLE_FIXTURE => [$idSpectacleFixture, PDO::PARAM_INT],
            self::ID_CHANNEL => [$idChannel, PDO::PARAM_INT]
        ]);
    }
}


