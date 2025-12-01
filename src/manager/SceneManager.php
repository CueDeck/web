<?php
namespace manager;

use config\Connection;
use gateways\SceneGateway;
use factory\IFactory;
use factory\SceneFactory;

class SceneManager {
    private SceneGateway $gateway;
    private IFactory $factory;

    public function __construct()
    {  
        global $dsn, $user, $passwd;

        $this->gateway = new SceneGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SceneFactory();
    }

    public function getPaginated(int $offset, int $limit) : array {
        $result = $this->gateway->getPaginated($_SESSION['id'], $offset, $limit);
        $scenes = [];
        foreach($result as $row){
            $scenes[] = $this->factory->create($row);
        }
        return $scenes;
    }

    public function postScene(array $scene) : bool{
        if ($this->gateway->post($scene)){
            $sceneId = (int) $this->gateway->getLastInsertedId();
            return $this->gateway->addToUser($_SESSION['id'], $sceneId);
        }
        return false;
    }

    public function deleteScene(int $id): bool{
        return $this->gateway->delete($id);
    }

    public function putScene(int $id, array $scene): bool{
        return $this->gateway->put($id, $scene);
    }
}