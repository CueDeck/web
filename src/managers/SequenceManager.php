<?php

namespace managers;

use factories\IFactory;
use config\Connection;
use gateways\SequenceGateway;
use gateways\SceneGateway;
use factories\SequenceFactory;
use factories\SceneFactory;

class SequenceManager {
    private SequenceGateway $sequenceGateway;
    private SceneGateway $sceneGateway;
    private IFactory $factory;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        
        $this->sequenceGateway = new SequenceGateway(new Connection($dsn, $user, $passwd));
        $this->sceneGateway = new SceneGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SequenceFactory();
    }
    
    public function getPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $results = $this->sequenceGateway->getPaginated($idSpectacle, $offset, $limit);
        $sequences = [];
        foreach($results as $result)
        {
            $sequences[$result['id']] = $this->factory->create($result);
        }
        return $sequences;
    }

    public function getCount(int $idSpectacle): int
    {
        return $this->sequenceGateway->getCount($idSpectacle);
    }

    public function getSequenceById(int $idSequence)
    {
        $result = $this->sequenceGateway->getSequenceById($idSequence);
        if ($result)
        {
            return $this->factory->create($result);
        }
        return null;
    }

    public function postSequence(int $idSpectacle, array $sequence): void
    {
        $place = $this->sequenceGateway->getCount($idSpectacle);
        $idSequence = $this->sequenceGateway->postSequence($idSpectacle, $sequence);
        if ($idSequence !== false)
        {
            $this->sequenceGateway->postSpectacleSequence($idSpectacle, (int)$idSequence, $place);
        }
    }

    public function putSequence(int $idSequence, array $sequence): void
    {
        $this->sequenceGateway->putSequence($idSequence, $sequence);
    }

    public function deleteSequence(int $idSequence): void
    {
        $this->sequenceGateway->deleteSequence($idSequence);
    }

    public function getBySequenceId(int $idSequence): array
    {
        $result = $this->sceneGateway->getSceneBySequenceId($idSequence);
        $scenes = [];
        $factory = new SceneFactory();
        foreach($result as $res){
            $scenes[$res['sequenceSceneId']] = $factory->create($res);
        }   
        return $scenes;
    }   

    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        $this->sceneGateway->postSceneToSequence($idSequence, $idScene, $place);
    }

    public function removeSceneFromSequence(int $idScene): void
    {
        $this->sceneGateway->deleteSceneFromSequence($idScene);
    }

    public function updateScenePlaceInSequence(int $idScene, int $place): void
    {
        $this->sceneGateway->updateScenePlaceInSequence($idScene, $place);
    }
}