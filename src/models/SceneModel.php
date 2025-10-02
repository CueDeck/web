<?php
namespace models;

require_once __DIR__ . '/../config/config.php';

class SceneModel{
    private array $data = array();

    public function getAllScene(): array {
        global $dsn, $user, $passwd;

        $sceneGw = new \gateways\SceneGateway($dsn, $user, $passwd);
        return $sceneGw->findAll();
    }
}


?>