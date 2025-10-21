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

    public function ajouterScene(string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $this->gateway->insert($nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
    }
    
    public function supprimerScene(int $id){
        $this->gateway->delete($id);
    }

    public function modifierScene(int $id, string $nom, string $date, int $duree, int $fadeIn, int $fadeOut, int $intensite){
        $this->gateway->update($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
    }

    public function getById(int $id){
        $result = $this->gateway->findById($id);
        if (empty($result)) return null;
        return new Scene( $result['id'], $result['nom'],$result['date'],$result['durée'],$result['fadeIn'],$result['fadeOut'],$result['intensité']);
    }

    public function getScenesByPage($offset, $limit){
        $result = $this->gateway->getScenesByPage($offset, $limit);
        foreach ($result as $row) {
            $scene = new Scene($row['id'], $row['nom'],$row['date'],$row['durée'],$row['fadeIn'],$row['fadeOut'],$row['intensité']);
            $scenes[] = $scene;
        }
        return $scenes;
    }

    public function getNbScenes(){
        return $this->gateway->getScenesCount();
    }
}


?>