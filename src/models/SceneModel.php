<?php
namespace models;

use entities\Scene;
use \gateways\SceneGateway;

require_once __DIR__ . '/../config/config.php';

class SceneModel{
    private SceneGateway $gateway;

    public function __construct(){
        global $dsn, $user, $passwd;

        $this->gateway = new SceneGateway($dsn, $user, $passwd);
    } 

    public function getAllScene(): array {
        return $this->gateway->findAll();
    }

    public function ajouterScene(Scene $scene){
        $this->gateway->insert($scene);
    } 
}


?>