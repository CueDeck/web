<?php
namespace services;

use factories\FixtureFactory;

class ServiceApi implements IService {
    private $apiUrl = 'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master/';


    // --- Spectacles ---
    public function getAllSpectacles(): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getSpectacleById(int $id)
    {
        throw new \Exception("Not implemented yet");
    }

    public function postSpectacle(string $name): string|bool
    {
        throw new \Exception("Not implemented yet");
    }

    public function putSpectacle(int $id, string $name): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function deleteSpectacle(int $id): void
    {
        throw new \Exception("Not implemented yet");
    }
        
    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void
    {
        throw new \Exception("Not implemented yet");
    }

    // --- Fixtures ---
    public function getFixturePaginated(int $offset, int $limit): array
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/fixture?id=" . $_SESSION['id'] . "&index=$offset&count=$limit");
        if ($response === false) {
            return [];
        }
        var_dump($response);
        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $items = $data['items'];  
            $fixtures = array_map(function($item) use ($factory) {
                return $factory->create($item); 
            }, $items);
        } else {
            $fixtures = [];
        }
        return $fixtures;
    }

    public function getFixtureById(int $idFixture): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getAllModesByFixture(int $idFixture): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getCountFixtures(): int
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/fixture/count");
        if ($response === false) {
            return 0;
        }
        return $response;
    }

    public function getFixturesBySpectacle(int $idSpectacle): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getFixtureInScene(int $idScene): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function postFixture(array $fixtureData): string|bool
    {
        $response = $this->postUrl($this->apiUrl . "api/v2/fixture", $fixtureData);
        if ($response === false) {
            return false;
        }
        $data = json_decode($response, true);
        var_dump($data);
        return $data['id'];
    }

    public function putFixture(int $idFixture, array $fixtureData): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function deleteFixture(int $idFixture): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function getFixtureSpectacleConfig(int $idSpectacleFixture): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function putFixtureConfig(int $idSpectacleFixture, array $configs): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function runFixtureTest(int $idSpectacleFixture): void
    {
        throw new \Exception("Not implemented yet");
    }

    // --- Séquences ---
    public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getCountSequences(int $idSpectacle): int
    {
        throw new \Exception("Not implemented yet");
    }

    public function getSequenceById(int $idSequence)
    {
        throw new \Exception("Not implemented yet");
    }

    public function postSequence(int $idSpectacle, array $sequenceData): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function putSequence(int $idSequence, array $sequenceData): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function deleteSequence(int $idSequence): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function removeSceneFromSequence(int $idScene): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function updateSequenceOrder(int $idSequence, array $orderedIds): void {
        throw new \Exception("Not implemented yet");
    }

    // --- Scènes ---
    public function getScenesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getSceneById(int $idScene)
    {
        throw new \Exception("Not implemented yet");
    }

    public function getDetailScene(int $idScene): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function getCountScenes(int $idSpectacle): int
    {
        throw new \Exception("Not implemented yet");
    }

    public function getScenesBySequence(int $idSequence): array
    {
        throw new \Exception("Not implemented yet");
    }

    public function postScene(int $idSpectacle, array $scene): string|bool
    {
        throw new \Exception("Not implemented yet");
    }

    public function putScene(int $idScene, array $scene): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function deleteScene(int $idScene): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function postFixtureToScene(int $idScene, int $idFixture, int $idMode): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function updateConfig(int $idScene, array $configs): void
    {
        throw new \Exception("Not implemented yet");
    }

    public function updateScene(int $idScene, array $scene)
    {
        throw new \Exception("Not implemented yet");
    }

    public function runScene(int $idScene): void
    {
        throw new \Exception("Not implemented yet");
    }


    // --- Authentification ---
    public function logInByEmail(string $email, string $password): bool
    {
        throw new \Exception("Not implemented yet");
    }

    public function logInByUsername(string $username, string $password): bool {
        throw new \Exception("Not implemented yet");
    }

    public function register(string $username, string $password, string $email): bool {
        throw new \Exception("Not implemented yet");
    }

    public function logout(): void {
        throw new \Exception("Not implemented yet");
    }

    private function getUrl(string $url) {
        $options = [
            "http" => [
                "method" => "GET",
                "header" => "Accept: application/json\r\n" .
                            "Content-Type: application/json\r\n",
                "ignore_errors" => true // Permet de récupérer le corps même si l'erreur est 404 ou 500
            ]
        ];
        $context = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }

    private function postUrl(string $url, array $data) {
        $jsonPayload = json_encode($data);
        var_dump($jsonPayload);
        $options = [
            "http" => [
                "method" => "POST",
                "header" => "Accept: application/json\r\n" .
                            "Content-Type: application/json\r\n".
                            "Content-Length: " . strlen($jsonPayload) . "\r\n",
                "content" => $jsonPayload  ,
                "ignore_errors" => true // Permet de récupérer le corps même si l'erreur est 404 ou 500
            ]
        ];
        $context = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }
}