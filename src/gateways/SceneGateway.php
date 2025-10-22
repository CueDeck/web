<?php 
namespace gateways;

use config\Connection;
use PDO;

/**
 * Data access layer for the "Scene" table.
 *
 * This gateway handles all database operations related to scenes,
 * including creation, retrieval, update, deletion, and pagination.
 * It communicates with the database through the Connection class.
 *
 * @author Eliot CHIEZE
 */
class SceneGateway{
    private Connection $co;


     /**
     * Initializes a new SceneGateway instance.
     *
     * @param string $dsn      Data Source Name for the database connection.
     * @param string $username Database username.
     * @param string $password Database password.
     */
    public function __construct(string $dsn, string $username, string $password){
        $this->co = new Connection($dsn, $username, $password);
    }


    /**
     * Inserts a new scene into the database.
     *
     * @param string $nom        Scene name.
     * @param string $date       Creation or modification date.
     * @param int    $duree      Duration of the scene.
     * @param int    $fadeIn     Fade-in duration.
     * @param int    $fadeOut    Fade-out duration.
     * @param int    $intensite  Light intensity value.
     * @return bool  True on success, false otherwise.
     */
    public function insert(string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite): bool{
        $query = "INSERT INTO Scene values(NULL,:nom, :duree, :fadeIn, :fadeOut, :intensite, :date)";
        return $this->co->executeQuery($query, array(
            ':nom' => array($nom,PDO::PARAM_STR),
            ':duree' => array($duree,PDO::PARAM_INT),
            ':fadeIn' => array($fadeIn,PDO::PARAM_INT),
            ':fadeOut' => array($fadeOut,PDO::PARAM_INT),
            ':intensite' => array($intensite,PDO::PARAM_INT),
            ':date' => array($date,PDO::PARAM_STR)));
    }


    /**
     * Finds scenes by name.
     *
     * @param string $nom Scene name to search for.
     * @return array Array of matching scene records.
     */
    public function findByName(string $nom): array {
        $query = "SELECT * FROM Scene WHERE nom = :nom";
        $this->co->executeQuery($query, [':nom' => [$nom, PDO::PARAM_STR]]);
        return $this->co->getResults();
    }


    /**
     * Retrieves a scene by its ID.
     *
     * @param int $id Scene ID.
     * @return array Scene data as an associative array.
     */
    public function findById(int $id): array{
        $query = "SELECT * FROM Scene WHERE id = :id";
        $this->co->executeQuery($query, [':id' => [$id, PDO::PARAM_INT]]);
        return $this->co->getResults()[0];
    }


    /**
     * Updates an existing scene.
     *
     * @param int    $id         Scene ID.
     * @param string $nom        New scene name.
     * @param string $date       Modification date.
     * @param int    $duree      New duration.
     * @param int    $fadeIn     New fade-in duration.
     * @param int    $fadeOut    New fade-out duration.
     * @param int    $intensite  New intensity value.
     * @return bool  True on success, false otherwise.
     */
    public function update(int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite): bool {
        $query = "UPDATE Scene SET 
                    nom = :nom,
                    durée = :duree,
                    fadeIn = :fadeIn,
                    fadeOut = :fadeOut,
                    intensité = :intensite,
                    date = :date
                WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':nom'       => [$nom,       PDO::PARAM_STR],
            ':duree'     => [$duree,     PDO::PARAM_INT],
            ':fadeIn'    => [$fadeIn,    PDO::PARAM_INT],
            ':fadeOut'   => [$fadeOut,   PDO::PARAM_INT],
            ':intensite' => [$intensite, PDO::PARAM_INT],
            ':date'      => [$date,      PDO::PARAM_STR],
            ':id'        => [$id,        PDO::PARAM_INT]
        ]);
    }


    /**
     * Deletes a scene by its ID.
     *
     * @param int $id Scene ID.
     * @return bool True on success, false otherwise.
     */
    public function delete(int $id): bool {
        $query = "DELETE FROM Scene WHERE id = :id";
        return $this->co->executeQuery($query, [
            ':id' => [$id, PDO::PARAM_INT]
        ]);
    }


    /**
     * Retrieves a paginated list of scenes.
     *
     * @param int $offset Starting index of the query.
     * @param int $limit  Maximum number of scenes to retrieve.
     * @return array List of scenes.
     */
    public function getScenesByPage(int $offset, int $limit): array {
        $query = "SELECT * FROM Scene ORDER BY date DESC LIMIT :limit OFFSET :offset";
        $this->co->executeQuery($query, [
            ':limit' => [$limit, PDO::PARAM_INT],
            ':offset' => [$offset, PDO::PARAM_INT]]);
        return  $this->co->getResults();
    }


    /**
     * Returns the total number of scenes in the database.
     *
     * @return int Total number of scenes.
     */
    public function getScenesCount(): int {
        $query = "SELECT COUNT(*) as total FROM Scene";
        $this->co->executeQuery($query);
        $row = $this->co->getResults()[0];
        return (int) $row['total'];
    }
}
