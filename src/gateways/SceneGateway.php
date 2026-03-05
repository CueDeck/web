<?php
namespace gateways;

use config\Connection;
use PDO;

class SceneGateway extends Gateway
{

    private const ID_SPECTACLE = ":idSpectacle";
    private const ID_SCENE = ":idScene";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function getPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $query = "SELECT * FROM Scene WHERE idSpectacle = :idSpectacle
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
        $query = "SELECT COUNT(*) as count FROM Scene WHERE idSpectacle = :idSpectacle";
        $this->co->executeQuery($query, [self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return (int) $result[0]['count'];
    }

    public function getSceneById(int $idScene)
    {
        $query = "SELECT * FROM Scene WHERE id = :idScene";
        $this->co->executeQuery($query, [self::ID_SCENE => [$idScene, PDO::PARAM_INT]]);
        $result = $this->co->getResults();
        return $result ? $result[0] : null;
    }

    public function postScene(int $idSpectacle, array $scene): string|bool
    {
        $query = "INSERT INTO Scene VALUES (null, :name, :time, :fadeIn, :fadeOut, :intensity, :date, :idSpectacle)";
        $this->co->executeQuery($query, [
            ':name' => [$scene['name'], PDO::PARAM_STR],
            ':time' => [$scene['time'], PDO::PARAM_INT],
            ':fadeIn' => [$scene['fadeIn'], PDO::PARAM_INT],
            ':fadeOut' => [$scene['fadeOut'], PDO::PARAM_INT],
            ':intensity' => [$scene['intensity'], PDO::PARAM_INT],
            ':date' => [$scene['date'], PDO::PARAM_STR],
            self::ID_SPECTACLE => [$idSpectacle, PDO::PARAM_INT],
        ]);
        return $this->getLastInsertedId();
    }

    public function putScene(int $idScene, array $scene): void
    {
        $query = "UPDATE Scene
                SET name = :name, time = :time, fadeIn = :fadeIn, fadeOut = :fadeOut,
                    intensity = :intensity, date = :date
                WHERE id = :idScene";
        $this->co->executeQuery($query, [
            ':name' => [$scene['name'], PDO::PARAM_STR],
            ':time' => [$scene['time'], PDO::PARAM_INT],
            ':fadeIn' => [$scene['fadeIn'], PDO::PARAM_INT],
            ':fadeOut' => [$scene['fadeOut'], PDO::PARAM_INT],
            ':intensity' => [$scene['intensity'], PDO::PARAM_INT],
            ':date' => [$scene['date'], PDO::PARAM_STR],
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
        ]);
    }

    public function deleteScene(int $idScene): void
    {
        $query = "DELETE FROM Scene WHERE id = :idScene";
        $this->co->executeQuery($query, [self::ID_SCENE => [$idScene, PDO::PARAM_INT]]);
    }

    public function getDetailScene(int $idScene): array
    {
        $query = "SELECT conf.value, c.id, c.type, c.numChannel, m.name as mName, f.name as fName
        FROM Configuration conf
        JOIN Scene s ON conf.idScene = s.id
        JOIN Channel c ON conf.idChannel = c.id
        JOIN Mode m ON c.idMode = m.id
        JOIN Fixture f ON m.idFixture = f.id
        WHERE conf.idScene = :idScene
        order by f.id ASC, c.numChannel ASC";
        $this->co->executeQuery($query, [self::ID_SCENE => [$idScene, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function getSceneBySequenceId(int $idSequence): array
    {
        $query = "SELECT ss.id as sequenceSceneId, s.* FROM Scene s
                JOIN Sequence_Scene ss ON s.id = ss.idScene
                WHERE ss.idSequence = :idSequence
                ORDER BY ss.classify ASC";
        $this->co->executeQuery($query, [':idSequence' => [$idSequence, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }

    public function postSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        $query = "INSERT INTO Sequence_Scene VALUES (null, :idSequence, :idScene, :place)";
        $this->co->executeQuery($query, [
            ':idSequence' => [$idSequence, PDO::PARAM_INT],
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
            ':place' => [$place, PDO::PARAM_INT],
        ]);
    }

    public function deleteSceneFromSequence(int $idScene): void
    {
        $query = "DELETE FROM Sequence_Scene WHERE id = :idScene";
        $this->co->executeQuery($query, [self::ID_SCENE => [$idScene, PDO::PARAM_INT]]);
    }

    public function updateScenePlaceInSequence(int $idScene, int $place): void
    {
        $query = "UPDATE Sequence_Scene SET classify = :place WHERE id = :idScene";
        $this->co->executeQuery($query, [
            ':place' => [$place, PDO::PARAM_INT],
            self::ID_SCENE => [$idScene, PDO::PARAM_INT],
        ]);
    }

    public function getValuesConfigScene(int $idScene): array
    {
        $query = "SELECT sf.address, c.numChannel, conf.value, c.isTechnical FROM SpectacleFixture sf
        JOIN Scene_spectacleFixture ssf ON sf.id = ssf.idSpectacleFixture
        JOIN Mode m on sf.idMode = m.id
        JOIN Channel c on m.id = c.idMode
        JOIN Configuration conf ON c.id = conf.idChannel
        WHERE ssf.idScene = :idScene AND conf.idScene = :idScene";
        $this->co->executeQuery($query, [self::ID_SCENE => [$idScene, PDO::PARAM_INT]]);
        return $this->co->getResults();
    }
}

