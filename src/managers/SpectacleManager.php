<?php

namespace managers;

use factories\SpectacleFactory;
use factories\IFactory;
use gateways\SpectacleGateway;
use config\Connection;

class SpectacleManager {
    private SpectacleGateway $spectacleGateway;
    private IFactory $spectacleFactory;

    public function __construct(){
        global $dsn, $user, $passwd;

        $this->spectacleGateway = new SpectacleGateway(new Connection($dsn, $user, $passwd));
        $this->spectacleFactory = new SpectacleFactory();
    }

    public function getAllSpectacles(): array {
        $results = $this->spectacleGateway->getAllSpectacles($_SESSION['id']);
        $spectacles = [];
        foreach($results as $result){
            $spectacles[] = $this->spectacleFactory->create($result);
        }
        return $spectacles;
    }

    public function getSpectacleById(int $idSpectacle) {
        $result = $this->spectacleGateway->getSpectacleById($idSpectacle);
        return $this->spectacleFactory->create($result[0]);
    }

    public function postSpectacle(string $name): string|bool {
        return $this->spectacleGateway->postSpectacle($_SESSION['id'], $name);
    }

    public function deleteSpectacle(int $idSpectacle): void {
        $this->spectacleGateway->deleteSpectacle($idSpectacle);
    }

    public function putSpectacle(int $idSpectacle, string $name): void {
        $this->spectacleGateway->putSpectacle($idSpectacle, $name);
    }
}