<?php
namespace models;

use entities\Scene;
use \gateways\SceneGateway;

require_once __DIR__ . '/../config/config.php';

/**
 * @author Eliot CHIEZE
 */

class SceneModel{
    private SceneGateway $gateway;

    public function __construct(){
        global $dsn, $user, $passwd;

        $this->gateway = new SceneGateway($dsn, $user, $passwd);
    } 

    public function getAllScene(): array {
        return $this->gateway->findAll();
    }

    public function ajouterScene(?int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $scene = new Scene($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $this->gateway->insert($scene);
    }
    
    public function supprimerScene(int $id){
        $this->gateway->delete($id);
    }

    public function modifierScene(int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $scene = new Scene($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $this->gateway->update($scene);
    }

    public function getById(int $id){
        return $this->gateway->findById($id);
    }

    public function getScenesByPage($offset, $limit){
        return $this->gateway->getScenesByPage($offset, $limit);
    }

    public function getNbScenes(){
        return $this->gateway->getScenesCount();
    }
}


?>