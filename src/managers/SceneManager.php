<?php
namespace managers;

use config\Connection;
use factories\IFactory;
use factories\SceneFactory;
use gateways\SceneGateway;

class SceneManager {
    private SceneGateway $sceneGateway;
    private IFactory $factory;

    public function __construct(){
        global $dsn, $user, $passwd;
        
        $this->sceneGateway = new SceneGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SceneFactory();
    }

    public function getPaginated(int $idSpectacle, int $offset, int $limit): array {
        $results = $this->sceneGateway->getPaginated($idSpectacle, $offset, $limit);
        $scenes = [];
        foreach($results as $result){
            $scenes[] = $this->factory->create($result);
        }
        return $scenes;
    }
    
    public function getCount(int $idSpectacle): int {
        return $this->sceneGateway->getCount($idSpectacle);
    }

    public function postScene(int $idSpectacle, array $scene): string|bool {
        return $this->sceneGateway->postScene($idSpectacle, $scene);
    }

    public function putScene(int $idScene, array $scene): void {
        $this->sceneGateway->putScene($idScene, $scene);
    }

    public function deleteScene(int $idScene): void {
        $this->sceneGateway->deleteScene($idScene);
    }
}