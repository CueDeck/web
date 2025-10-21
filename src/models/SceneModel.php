<?php
namespace models;

use entities\Scene;
use \gateways\SceneGateway;

require_once __DIR__ . '/../config/config.php';

/**
 * Business logic layer for managing Scene entities.
 *
 * The SceneModel acts as an intermediary between the controllers and
 * the data access layer (SceneGateway). It handles operations such as
 * adding, updating, deleting, and retrieving scenes while mapping
 * database results to Scene objects.
 *
 * @author Eliot CHIEZE
 */
class SceneModel{
    private SceneGateway $gateway;


    /**
     * Initializes a new SceneModel instance and connects to the database
     * using global configuration parameters.
     */
    public function __construct(){
        global $dsn, $user, $passwd;

        $this->gateway = new SceneGateway($dsn, $user, $passwd);
    } 

    /**
     * Adds a new scene to the database.
     *
     * @param string $nom        Scene name.
     * @param string $date       Creation date.
     * @param int    $duree      Scene duration.
     * @param int    $fadeIn     Fade-in duration.
     * @param int    $fadeOut    Fade-out duration.
     * @param int    $intensite  Light intensity value.
     * @return void
     */
    public function ajouterScene(string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $this->gateway->insert($nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
    }
    

    /**
     * Deletes a scene by its ID.
     *
     * @param int $id Scene ID.
     * @return void
     */
    public function supprimerScene(int $id){
        $this->gateway->delete($id);
    }

    /**
     * Updates an existing scene in the database.
     *
     * @param int    $id         Scene ID.
     * @param string $nom        Updated scene name.
     * @param string $date       Update date.
     * @param int    $duree      Updated duration.
     * @param int    $fadeIn     Updated fade-in duration.
     * @param int    $fadeOut    Updated fade-out duration.
     * @param int    $intensite  Updated intensity value.
     * @return void
     */
    public function modifierScene(int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $this->gateway->update($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
    }

    /**
     * Retrieves a scene by its ID and returns it as a Scene object.
     *
     * @param int $id Scene ID.
     * @return Scene|null The corresponding Scene object, or null if not found.
     */
    public function getById(int $id){
        $result = $this->gateway->findById($id);
        if (empty($result)) return null;
        return new Scene( $result['id'], $result['nom'],$result['date'],$result['durée'],$result['fadeIn'],$result['fadeOut'],$result['intensité']);
    }

    /**
     * Retrieves a paginated list of scenes as Scene objects.
     *
     * @param int $offset Starting index for pagination.
     * @param int $limit  Maximum number of scenes to retrieve.
     * @return Scene[] Array of Scene objects.
     */
    public function getScenesByPage($offset, $limit){
        $result = $this->gateway->getScenesByPage($offset, $limit);
        foreach ($result as $row) {
            $scene = new Scene($row['id'], $row['nom'],$row['date'],$row['durée'],$row['fadeIn'],$row['fadeOut'],$row['intensité']);
            $scenes[] = $scene;
        }
        return $scenes;
    }

    /**
     * Returns the total number of scenes in the database.
     *
     * @return int Total number of scenes.
     */
    public function getNbScenes(){
        return $this->gateway->getScenesCount();
    }
}


?>