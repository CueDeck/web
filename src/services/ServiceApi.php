<?php
namespace services;

use entities\ChannelType;
use factories\SpectacleFactory;
use factories\FixtureFactory;
use factories\ModeFactory;

class ServiceApi implements IService {
    private $apiUrl = 'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master/';
    private ?int $lastHttpCode = null;

    // --- Spectacles ---
    public function getAllSpectacles(int $index, int $count): array
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/spectacles?id=" . $_SESSION['id'] . "&index=$index&count=$count");
        if ($response === false) {
            return [];
        }
        $factory = new SpectacleFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $items = $data['items'];  
            $spectacles = array_map(function($item) use ($factory) {
                return $factory->create($item); 
            }, $items);
        } else {
            $spectacles = [];
        }
        return $spectacles;
    }

    public function getCountSpectacles(): int
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/spectacles/count");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSpectacleById(int $id)
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/spectacles/$id");
        if (!$response === false) {
            $factory = new SpectacleFactory();
            $data = json_decode($response, true);
            if (!empty($data)) {
                return $factory->create($data);
            }
        }
        return null;
        
    }

    public function postSpectacle(string $name): string|bool
    {
        var_dump($_SESSION['id']);
        $response = $this->postUrl($this->apiUrl . "api/v2/spectacles?userId=$_SESSION[id]", [
            '$type' => "Spectacle",
            "name" => $name,
            "elements" => []
        ]);
        var_dump($response);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        var_dump($data);
        return $data['id'] ?? false;
    }

    public function putSpectacle(int $id, string $name): void
    {
        $this->putUrl($this->apiUrl . "api/v2/spectacles/$id", [
            "name" => $name
        ]);
    }

    public function deleteSpectacle(int $id): void
    {
        $this->deleteUrl($this->apiUrl . "api/v2/spectacles/$id");
    }
        
    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void
    {
        $this->postUrl($this->apiUrl . "api/v2/spectacles/$idSpectacle/fixture", [
            "ModeId" => $idMode,
            "address" => $address
        ]);
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "api/v2/spectacles/fixture/$idFixture");
    }

    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void
    {
        $this->putUrl($this->apiUrl . "api/v2/spectacles/$idSpectacle/fixture/order", [
            "orderedIds" => $orderedIds
        ]);
    }

    // --- Fixtures ---
    public function getFixturePaginated(int $offset, int $limit): array
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/fixture?id=" . $_SESSION['id'] . "&index=$offset&count=$limit");
        if ($response === false) {
            return [];
        }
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
        $response = $this->getUrl($this->apiUrl . "api/v2/fixture/$idFixture");
        if ($response === false) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $fixtures =  $factory->create($data);
            $modesData = [];
            if (isset($data['elements'])) {
                foreach ($data['elements'] as $mode) {
                    if (isset($mode['$type']) && $mode['$type'] === 'mode') {
                        
                        $channels = [];
                        if (isset($mode['elements']) && is_array($mode['elements'])) {
                            foreach ($mode['elements'] as $channel) {
                                if (isset($channel['$type']) && $channel['$type'] === 'channel') {
                                    $channel['type'] = ChannelType::tryFrom($channel['channelType']);
                                    $channel['IsTechnical'] = $channel['isTechnical'] ? 1:0;
                                    $channels[] = $channel;
                                }
                            }
                        }

                        $modesData[] = [
                            'id'           => $mode['id'] ?? null,
                            'name'         => $mode['name'] ?? '',
                            'channelCount' => count($channels),
                            'channel'      => $channels
                        ];
                    }
                }
            }
        } else {
            $fixtures = [];
            $modesData = [];
        }
        return ['fixture' => $fixtures, 'modes' => $modesData];
    }

    public function getAllModesByFixture(int $idFixture): array
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/fixture/$idFixture/mode");
        if ($response === false) {
            return [];
        }
        $factory = new ModeFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $items = $data['items'];  
            $modes = array_map(function($item) use ($factory) {
                return $factory->create($item); 
            }, $items);
        } else {
            $modes = [];
        }
        return $modes;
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
        $response = $this->getUrl($this->apiUrl . "api/v2/scene/$idScene/fixture");
        if ($response === false) {
            return [];
        }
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

    public function postFixture(array $fixtureData): string|bool
    {
        
        $fixtureBody = $this->constrFixtureBody($fixtureData);
        $response = $this->postUrl($this->apiUrl . "api/v2/fixture?userId=$_SESSION[id]", $fixtureBody);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putFixture(int $idFixture, array $fixtureData): void
    {
        $fixtureBody = $this->constrFixtureBody($fixtureData);

        $this->putUrl($this->apiUrl . "api/v2/fixture/$idFixture", $fixtureBody);

    }

    private function constrFixtureBody(array $fixtureData){
        $fixtureBody = [
            "id" => 0,
            '$type' => "fixture",
            "name" => $fixtureData["name"],
            "elements" => [],
            "manufacturer" => $fixtureData["manufacturer"],
            "reference" => $fixtureData["reference"],
            "address" => 0
        ];

        foreach ($fixtureData["modes"] as $mode) {
            $mode_ = [
                '$type' => 'mode', // EN PREMIER
                'id' => 0,
                'name' => $mode['name'],
                "fixture" => [],
                'elements' => []
            ];

            foreach ($mode['channels'] as $index => $channel) {
                $mode_['elements'][] = [
                    '$type' => 'channel', // EN PREMIER
                    'id' => 0,
                    'value' => $index + 1,
                    'channelType' => $channel['type'] ?? 'DIMMER',
                    'isTechnical' => isset($channel['isTechnical']) ? (bool)$channel['isTechnical'] : true
                ];
            }
            $fixtureBody['elements'][] = $mode_;
        }
        return $fixtureBody;
    }

    public function deleteFixture(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "api/v2/fixture/$idFixture");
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
        $reponse = $this->getUrl($this->apiUrl . "api/v2/spectacles/$idSpectacle/sequence?index=$offset&count=$limit");
        if ($reponse === false) {
            return [];
        }
        $factory = new SpectacleFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            $items = $data['items'];  
            $sequences = array_map(function($item) use ($factory) {
                return $factory->create($item); 
            }, $items);
        } else {
            $sequences = [];    
        }
        return $sequences;   
    }

    public function getCountSequences(int $idSpectacle): int
    {
        $response = $this->getUrl($this->apiUrl . "api/v2/spectacles/$idSpectacle/sequence/count");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSequenceById(int $idSequence)
    {
        throw new \Exception("Not implemented yet");
    }

    public function postSequence(int $idSpectacle, array $sequenceData): void
    {
        $this->postUrl($this->apiUrl . "api/v2/spectacles/$idSpectacle/sequence", $sequenceData);
    }

    public function putSequence(int $idSequence, array $sequenceData): void
    {
        $this->putUrl($this->apiUrl . "api/v2/sequence/$idSequence", $sequenceData);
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
        $response = $this->postUrl($this->apiUrl . "auth/login", [
            "email" => $email,
            "password" => $password
            ]);
        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['accessToken'])) {
                $_SESSION['auth_token'] = $data['accessToken'];
                $_SESSION['refresh_token'] = $data['refreshToken'];
                $meResponse = $this->getUrl($this->apiUrl . "auth/me");
                if ($meResponse !== false && $this->lastHttpCode === 200) {
                    $meData = json_decode($meResponse, true);
                    $_SESSION['id'] = $meData['id'];
                    return true;
                }
            }
        }
        return false;
    }

    public function logInByUsername(string $username, string $password): bool {
        throw new \Exception("Not implemented yet");
    }

    private function refresh(): bool
    {
        if (!isset($_SESSION['refresh_token'])) return false;

        $response = $this->request(
            "POST",
            $this->apiUrl . "auth/refresh", [
            "refreshToken" => $_SESSION['refresh_token']],
            true);

        if ($response !== false && $this->lastHttpCode === 200)
        {
            $data = json_decode($response, true);
            $_SESSION['auth_token'] = $data['accessToken'] ?? null;
            if (isset($data['refreshToken']))
            {
                $_SESSION['refresh_token'] = $data['refreshToken'];
            }
            return true;
        }
        return false;
    }

    public function register(string $username, string $password, string $email): bool {
        $response = $this->postUrl($this->apiUrl . "auth/register", [
            "username" => $username,
            "password" => $password,
            "email" => $email
        ]);
    
        return $response !== false && ($this->lastHttpCode === 200 || $this->lastHttpCode === 201);
    }

    public function logout(): void {
        $this->lastHttpCode = null;
        session_unset();
        session_destroy();
    }

    private function request(string $method, string $url, ?array $data = null, bool $retry = false) {
        $jsonPayload = $data ? json_encode($data) : null;
        
        $headers = [
            "Accept: application/json",
            "Content-Type: application/json",
        ];

        if ($jsonPayload) {
            $headers[] = "Content-Length: " . strlen($jsonPayload);
        }

        if (isset($_SESSION['auth_token'])) {
            $headers[] = "Authorization: Bearer " . $_SESSION['auth_token'];
        }

        $options = [
            "http" => [
                "method" => $method,
                "header" => implode("\r\n", $headers) . "\r\n",
                "content" => $jsonPayload,
                "ignore_errors" => true
            ]
        ];

        $context = stream_context_create($options);
        $response = file_get_contents($url, false, $context);

        if (isset($http_response_header)) {
            preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $matches);
            $this->lastHttpCode = (int)$matches[1];
        }

        if ($this->lastHttpCode === 401 && !$retry && isset($_SESSION['refresh_token'])) {
            if ($this->refresh()) {
                return $this->request($method, $url, $data, true);
            }
        }

        return $response;
    }

    private function getUrl(string $url) {
        return $this->request("GET", $url);
    }

    private function postUrl(string $url, array $data) {
        return $this->request("POST", $url, $data);
    }

    private function putUrl(string $url, array $data) {
        return $this->request("PUT", $url, $data);
    }

    private function deleteUrl(string $url) {
        return $this->request("DELETE", $url);
    }
}
