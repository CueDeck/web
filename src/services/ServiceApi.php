<?php
namespace services;

use entities\Channel;
use entities\ChannelType;
use factories\SpectacleFactory;
use factories\FixtureFactory;
use factories\ModeFactory;
use factories\SceneFactory;
use factories\SequenceFactory;
use factories\ChannelFactory;

class ServiceApi implements IService
{
    private $apiUrl =
        'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-' .
        'sae-assistant-regie/regie-master/api/v2/';
    private ?int $lastHttpCode = null;

    private const TYPE = '$type';

    // --- Spectacles ---
    public function getAllSpectacles(int $index, int $count): array
    {
        $response = $this->getUrl(
            $this->apiUrl . "spectacle?id=" . $_SESSION['id'] . "&index=$index&count=$count"
        );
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
        $response = $this->getUrl($this->apiUrl . "spectacle/count");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSpectacleById(int $id)
    {
        $response = $this->getUrl($this->apiUrl . "spectacle/$id");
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
        $response = $this->postUrl($this->apiUrl . "spectacle?idUser=$_SESSION[id]", [
            self::TYPE => "Spectacle",
            "name" => $name,
            "elements" => []
        ]);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putSpectacle(int $id, string $name): void
    {
        $this->putUrl($this->apiUrl . "spectacle/$id", [
            "name" => $name
        ]);
    }

    public function deleteSpectacle(int $id): void
    {
        $this->deleteUrl($this->apiUrl . "spectacle/$id");
    }

    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void
    {
        $this->postUrl(
            $this->apiUrl . "spectacle/$idSpectacle/fixture?idMode=$idMode&address=$address",
            []
        );
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "spectacle/fixture/$idFixture");
    }

    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void
    {
        $this->putUrl($this->apiUrl . "spectacle/$idSpectacle/order", $orderedIds
        );
    }

    // --- Fixtures ---
    public function getFixturePaginated(int $offset, int $limit): array
    {
        $response = $this->getUrl(
            $this->apiUrl . "fixture?id=" . $_SESSION['id'] . "&index=$offset&count=$limit"
        );
        if ($response === false || $this->lastHttpCode === 404) {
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
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture");
        if ($response === false || $this->lastHttpCode === 404) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $fixtures =  $factory->create($data);
            $modesData = [];
            if (isset($data['elements'])) {
                foreach ($data['elements'] as $mode) {
                    if (isset($mode[self::TYPE]) && $mode[self::TYPE] === 'mode') {

                        $channels = [];
                        if (isset($mode['elements']) && is_array($mode['elements'])) {
                            foreach ($mode['elements'] as $channel) {
                                if (isset($channel[self::TYPE]) && $channel[self::TYPE] === 'channel') {
                                    $channel['type'] = ChannelType::tryFrom($channel['channelType']);
                                    $channel['IsTechnical'] = $channel['isTechnical'] ? 1:0;
                                    $channels[] = $channel;
                                }
                            }
                        }

                        $modesData[] = [
                            'id' => $mode['id'] ?? null,
                            'name' => $mode['name'] ?? '',
                            'channelCount' => count($channels),
                            'channel' => $channels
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
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture/modes");
        if ($response === false) {
            return [];
        }
        $data = json_decode($response, true);
        if (!empty($data)) {
            return $data;
        }
        return [];
    }

    public function getCountFixtures(): int
    {
        $response = $this->getUrl($this->apiUrl . "fixture/count");
        if ($response === false) {
            return 0;
        }
        return $response;
    }

    public function getFixturesBySpectacle(int $idSpectacle): array
    {
        $reponse = $this->getUrl($this->apiUrl . "fixture/spectacle/$idSpectacle");
        if ($reponse === false) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {

            foreach ($data as $fixture) {
                $fixtures[] = [
                    $factory->create($fixture),
                    'mode' => $fixture['elements'][0]['name']
                ];
            }
        } else {
            $fixtures = [];
        }
        return $fixtures;
    }



    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        $reponse = $this->getUrl($this->apiUrl . "fixture/unused?spectacleId=$idSpectacle&sceneId=$idScene");
        if ($reponse === false) {
            return [];
        }
        $fixtures = [];
        $factory = new FixtureFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            foreach($data as $fixture) {
                $fixtures[] = [
                    $factory->create($fixture),
                    'mode' => [
                        'id' => $fixture['elements'][0]['id'],
                        'name' => $fixture['elements'][0]['name']
                    ]
                ];
            }
        }
        return $fixtures;
    }

    public function getFixtureInScene(int $idScene): array
    {
        $response = $this->getUrl($this->apiUrl . "scene/$idScene/fixture");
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

        $response = $this->postUrl($this->apiUrl . "fixture?userId=$_SESSION[id]", $fixtureBody);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putFixture(int $idFixture, array $fixtureData): void
    {
        $fixtureBody = $this->constrFixtureBody($fixtureData);

        $this->putUrl($this->apiUrl . "fixture/$idFixture", $fixtureBody);

    }

    private function constrFixtureBody(array $fixtureData)
    {
        $fixtureBody = [
            "id" => 0,
            self::TYPE => "fixture",
            "name" => $fixtureData["name"],
            "elements" => [],
            "manufacturer" => $fixtureData["manufacturer"],
            "reference" => $fixtureData["reference"],
            "address" => 0
        ];

        foreach ($fixtureData["modes"] as $mode) {
            $mode_ = [
                self::TYPE => 'mode', // EN PREMIER
                'id' => 0,
                'name' => $mode['name'],
                "fixture" => [],
                'elements' => []
            ];

            foreach ($mode['channels'] as $index => $channel) {
                // Normalize legacy key casing and convert to bool
                $rawIsTechnical = $channel['isTechnical'] ?? $channel['IsTechnical'] ?? false;
                $isTechnical = filter_var($rawIsTechnical, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                $mode_['elements'][] = [
                    self::TYPE => 'channel', // EN PREMIER
                    'id' => 0,
                    'value' => $index,
                    'channelType' => $channel['type'] ?? 'DIMMER',
                    'isTechnical' => $isTechnical === null ? false : $isTechnical
                ];
            }
            $fixtureBody['elements'][] = $mode_;
        }
        return $fixtureBody;
    }

    public function deleteFixture(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "fixture/$idFixture");
    }

    /**
     * Import a QLC+ fixture definition (.qxf/.xml) and create the corresponding fixture
     * in the remote API. Files are expected to be complete (no external lookup).
     *
     * @return array{success:bool,createdId:string|bool|null,fixture:array|null,errors:array<int,string>}
     */
    public function importFixtureFromQlcFile(string $filePath): array
    {
        $errors = [];

        if (!is_readable($filePath)) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['File not readable or missing.'],
            ];
        }

        $xmlContent = file_get_contents($filePath);
        if ($xmlContent === false) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['Unable to read uploaded file.'],
            ];
        }

        $parsed = $this->parseQlcFixtureXml($xmlContent);
        if ($parsed === null) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['The file is not a valid QLC+ XML.'],
            ];
        }

        if (empty($parsed['fixture']['modes'])) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => $parsed['fixture'],
                'errors' => ['No usable mode found in the QLC+ definition.'],
            ];
        }

        $createdId = $this->postFixture($parsed['fixture']);
        if ($createdId === false) {
            $errors[] = "Fixture creation failed on remote API.";
        }

        return [
            'success' => $createdId !== false,
            'createdId' => $createdId,
            'fixture' => $parsed['fixture'],
            'errors' => $errors,
        ];
    }

    public function getFixtureSpectacleConfig(int $idSpectacleFixture): array
    {
        $response = $this->getValuesConfigSpectacleFixture($idSpectacleFixture);
        $channels = [];
        $factory = new ChannelFactory();
        foreach ($response as $channel) {
            $channels[] = $factory->create([
                'id' => $channel['channelId'],
                'address' => $channel['address'],
                'numChannel' => $channel['numChannel'],
                'isTechnical' => $channel['isTechnical'],
                'type' => $channel['channelType'],
                'value' => $channel['value']
            ]);
        }


        return $channels;
    }

    public function putFixtureConfig(int $idSpectacleFixture, array $configs): void
    {
        $content = [];
        foreach ($configs as $key => $config) {
            $content[] = [
                "channelId" => (int)$key,
                "value" => (int)$config
            ];
        }
        $this->putUrl($this->apiUrl . "fixture/$idSpectacleFixture/configurations", $content);
    }

    public function getValuesConfigSpectacleFixture(int $idFixture): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture/configurations");
        if ($response === false) {
            return [];
        }
        $data = json_decode($response, true);

        if (!empty($data)) {
            return $data;
        }
        return [];
    }

    // --- Séquences ---
    public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $reponse = $this->getUrl($this->apiUrl . "sequence?id=$idSpectacle&index=$offset&count=$limit");
        if ($reponse === false) {
            return [];
        }
        $factory = new SequenceFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            $items = $data['items'];
            $sequences = [];
            $place = 0;
            foreach($items as $item){
                $item['dateCreation'] = $item['creationDate'];
                $item['dateLastModif'] = $item['lastModifiedDate'];
                $item['place'] = $place++;
                $sequences[$item['id']] = $factory->create($item);
            }
        } else {
            $sequences = [];
        }
        var_dump($sequences);
        return $sequences;
    }

    public function getCountSequences(int $idSpectacle): int
    {
        $response = $this->getUrl($this->apiUrl . "sequence/count/$idSpectacle");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSequenceById(int $idSequence)
    {
        $reponse = $this->getUrl($this->apiUrl . "sequence/$idSequence");
        if (!$reponse === false) {
            $factory = new SequenceFactory();
            $data = json_decode($reponse, true);
            if (!empty($data)) {
                $data['dateCreation'] = $data['creationDate'];
                $data['dateLastModif'] = $data['lastModifiedDate'];
                return $factory->create($data);
            }
        }
    }

    public function postSequence(int $idSpectacle, array $sequenceData): void
    {
        $this->postUrl($this->apiUrl . "sequence?idSpectacle=$idSpectacle", $sequenceData);
    }

    public function putSequence(int $idSequence, array $sequenceData): void
    {
        $this->putUrl($this->apiUrl . "sequence/$idSequence", $sequenceData);
    }

    public function deleteSequence(int $idSequence): void
    {
        $this->deleteUrl($this->apiUrl . "sequence/$idSequence");
    }

    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        $this->postUrl($this->apiUrl . "sequence/$idSequence/scene?idScene=$idScene", []);
    }

    public function removeSceneFromSequence(int $idScene): void
    {
        $this->deleteUrl($this->apiUrl . "sequence/scene/$idScene");
    }

    public function updateSequenceOrder(int $idSequence, array $orderedIds): void
    {
        $url = rtrim($this->apiUrl, '/') . "/sequence/$idSequence/reorder";
        $this->putUrl($url, $orderedIds);
    }

    // --- Scènes ---
    public function getScenesPaginated(int $idSpectacle, int $offset, int $count): array
    {
        $reponse = $this->getUrl($this->apiUrl . "scene/?id=$idSpectacle&index=$offset&count=$count");
        if ($reponse === false) {
            return [];
        }
        $factory = new SceneFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            $items = $data['items'];
            $scenes = array_map(function($item) use ($factory) {
                return $factory->create($item);
            }, $items);
        } else {
            $scenes = [];
        }
        return $scenes;
    }

    public function getSceneById(int $idScene)
    {
        $reponse = $this->getUrl($this->apiUrl . "scene/$idScene");
        if (!$reponse === false) {
            $factory = new SceneFactory();
            $data = json_decode($reponse, true);
            if (!empty($data)) {
                return ($factory->create($data));
            }
        }
        return null;
    }

    public function getDetailScene(int $idScene): array
    {
        $reponse = $this->getUrl($this->apiUrl . "scene/$idScene/detail");
        if ($reponse === false) {
            return [];
        }

        $data = json_decode($reponse, true);
        if (!empty($data['channels'])) {
            foreach($data['channels'] as $channel) {
                $channels[] = [
                    'value' => $channel['value'],
                    'id' => $channel['channelId'],
                    'type' => $channel['channelType'],
                    'mName' => $channel['modeName'],
                    'fName' => $channel['fixtureName'],
                    'numChannel' => $channel['numChannel'],
                    'address' => $channel['address'],
                    'isTechnical' => $channel['isTechnical']
                ];
            }
            return $channels;
        }
        return [];
    }

    public function getCountScenes(int $idSpectacle): int
    {
        $reponse = $this->getUrl($this->apiUrl . "scene/count?spectacleId=$idSpectacle");
        if ($reponse === false) {
            return 0;
        }
        return (int)$reponse;
    }

    public function getScenesBySequence(int $idSequence): array
    {
        $reponse = $this->getUrl($this->apiUrl . "scene/sequence/$idSequence");
        if ($reponse === false) {
            return [];
        }
        $factory = new SceneFactory();
        $data = json_decode($reponse, true);
        $scenes = [];
        if (!empty($data["items"])) {
            foreach ($data["items"] as $scene) {
                $scenes[$scene["idSequenceScene"]] = $factory->create($scene["scene"]);
            }
        }
        return $scenes;
    }

    public function postScene(int $idSpectacle, array $scene): string|bool
    {
        $sceneBody = $this->constrSceneBody($scene);
        $response = $this->postUrl($this->apiUrl . "scene?idSpectacle=$idSpectacle", $sceneBody);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putScene(int $idScene, array $scene): void
    {
        $sceneBody = $this->constrSceneBody($scene);
        $this->putUrl($this->apiUrl . "scene/$idScene", $sceneBody);
    }

    private function constrSceneBody(array $sceneData)
    {
        $sceneBody = [
            "id" => 0,
            self::TYPE => "scene",
            "name" => $sceneData["name"],
            "elements" => [],
            "time" => $sceneData["time"],
            "fadeIn" => $sceneData["fadeIn"],
            "fadeOut" => $sceneData["fadeOut"],
            "intensity" => $sceneData["intensity"],
            "date" => $sceneData["date"]
        ];
        return $sceneBody;
    }

    public function deleteScene(int $idScene): void
    {
        $this->deleteUrl($this->apiUrl . "scene/$idScene");
    }

    public function postFixtureToScene(int $idScene, int $idFixture, int $idMode): void
    {
        $this->postUrl($this->apiUrl . "scene/$idScene/fixtures?fixtureId=$idFixture&modeId=$idMode", []);
    }

    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void
    {
        $this->deleteUrl($this->apiUrl . "scene/$idScene/fixture/$idSpectacleFixture");
    }

    public function updateConfig(int $idScene, array $configs): void
    {
        $content = [];
        foreach ($configs as $key => $config) {
            $content[] = [
                "channelId" => (int)$key,
                "value" => (int)$config
            ];
        }
        $this->putUrl($this->apiUrl . "scene/$idScene/channels", $content);
    }

    public function updateScene(int $idScene, array $scene)
    {
        $this->putScene($idScene, [
            "id" => $idScene,
            self::TYPE => "scene",
            "name" => $scene["name"],
            "time" => $scene["time"],
            "fadeIn" => $scene["fadeIn"],
            "fadeOut" => $scene["fadeOut"],
            "intensity" => $scene["intensity"],
            "date" => $scene["date"]
        ]);
    }

    public function getValuesConfigScene(int $idScene): array
    {
        $response = $this->getDetailScene($idScene);
        if (!empty($response)) {
            $values = [];
            foreach($response as $channel) {
                $values[] = [
                    'address' => $channel['address'],
                    'numChannel' => $channel['numChannel'],
                    'value' => $channel['value'],
                    'isTechnical' => $channel['isTechnical']
                ];
            }
            return $values;
        }
        return [];
    }



    // --- Authentification ---
    public function logInByEmail(string $email, string $password): bool
    {
        $password = password_hash($password, PASSWORD_BCRYPT);
        $response = $this->postUrl($this->apiUrl . "auth/login", [
            "email" => $email, "password" => $password
            ]);
        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['accessToken'])) {
                $token = $data['accessToken'];
                $_SESSION['auth_token'] = $token;
                $_SESSION['refresh_token'] = $data['refreshToken'];

                $urlMe = $this->apiUrl . "auth/me/";

                $opts = [
                    "http" => [
                        "method" => "GET",
                        "header" => "Authorization: Bearer " . trim($token) . "\r\n"
                            . "Accept: application/json\r\n",
                        "ignore_errors" => true,
                        "follow_location" => false
                    ]
                ];
                $context = stream_context_create($opts);
                $meResponse = file_get_contents($urlMe, false, $context);

                $_SESSION['id'] = "pas auth me";
                $_SESSION['debug'] = $http_response_header;

                if ($meResponse !== false && $this->lastHttpCode === 200) {
                    $meData = json_decode($meResponse, true);
                    $_SESSION['id'] = $meData['id'];
                    return true;
                }
            }
        }
        return false;
    }

    public function logInByUsername(string $username, string $password): bool
    {
        throw new \Exception("Not implemented yet");
    }

    private function refresh(): bool
    {
        if (!isset($_SESSION['refresh_token'])) {
            return false;
        }

        $response = $this->request(
            "POST", $this->apiUrl . "auth/refresh", [
            "refreshToken" => $_SESSION['refresh_token']], true);

        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            $_SESSION['auth_token'] = $data['accessToken'] ?? null;
            if (isset($data['refreshToken'])) {
                $_SESSION['refresh_token'] = $data['refreshToken'];
            }
            return true;
        }
        return false;
    }

    public function register(string $username, string $password, string $email): bool
    {
        $password = password_hash($password, PASSWORD_BCRYPT);
        $response = $this->postUrl($this->apiUrl . "auth/register", [
            "email" => $email, "password" => $password, "username" => $username, ]);

        return $response !== false && ($this->lastHttpCode === 200 || $this->lastHttpCode === 201);
    }

    public function logout(): void
    {
        $this->lastHttpCode = null;
        session_unset();
        session_destroy();
    }

    private function request(
        string $method,
        string $url,
        ?array $data = null,
        bool $retry = false,
        ?string $token = null
    )
    {
        $jsonPayload = $data ? json_encode($data) : null;

        $headers = [
            "Accept: application/json", "Content-Type: application/json", ];

        // LOG: Afficher la requête
        error_log("[API] $method " . $url);

        if ($jsonPayload) {
            $headers[] = "Content-Length: " . strlen($jsonPayload);
        }

        $activeToken = $token ?? ($_SESSION['auth_token'] ?? null);

        if ($activeToken) {
            $headers[] = "Authorization: Bearer " . trim($activeToken);
            error_log("[API] Token present: YES");
        } else {
            error_log("[API] Token present: NO");
        }

        // Utiliser cURL pour une meilleure gestion HTTPS
        if (extension_loaded('curl')) {
            error_log("[API] Using cURL");
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            if ($jsonPayload) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }

            $response = curl_exec($ch);
            $this->lastHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $curlError = curl_error($ch);

            error_log("[API] Response Code: " . $this->lastHttpCode);
            if ($curlError) {
                error_log("[API] cURL Error: " . $curlError);
            }

            // Séparer les headers de la réponse
            return substr($response, $header_size);
        }

        // Fallback sur file_get_contents
        error_log("[API] Using file_get_contents (fallback)");
        $options = [
            "http" => [
                "method" => $method,
                "header" => implode("\r\n", $headers),
                "content" => $jsonPayload,
                "ignore_errors" => true,
            ]
        ];

        $context = stream_context_create($options);
        error_log("[API] Attempting request to: " . $url);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            error_log("[API] file_get_contents returned FALSE");
            $error = error_get_last();
            if ($error) {
                error_log("[API] Last error: " . $error['message']);
            }
        } else {
            error_log("[API] file_get_contents returned data: " . strlen($response) . " bytes");
        }

        if (isset($http_response_header)) {
            error_log("[API] HTTP Headers received");
            preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $matches);
            $this->lastHttpCode = (int)($matches[1] ?? 0);
            error_log("[API] Response Code: " . $this->lastHttpCode);
        } else {
            error_log("[API] No HTTP headers available");
            $this->lastHttpCode = null;
        }

        if ($this->lastHttpCode === 401 && !$retry && isset($_SESSION['refresh_token'])) {
            if ($this->refresh()) {
                return $this->request($method, $url, $data, true);
            }
        }

        return $response;
    }

    private function getUrl(string $url)
    {
        return $this->request("GET", $url);
    }

    private function postUrl(string $url, array $data)
    {
        return $this->request("POST", $url, $data);
    }

    private function putUrl(string $url, array $data)
    {
        return $this->request("PUT", $url, $data);
    }

    private function deleteUrl(string $url)
    {
        return $this->request("DELETE", $url);
    }

    /**
     * Parse a QLC+ fixture XML into the format expected by postFixture().
     *
     * @param string      $xmlContent        Raw XML content.
     * @param string|null $manufacturerHint  Manufacturer to use if missing in XML.
     * @param string|null $modelHint         Model to use if missing in XML.
     *
     * @return array|null
     */
    private function parseQlcFixtureXml(string $xmlContent, ?string $manufacturerHint = null, ?string $modelHint = null): ?array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent);
        if ($xml === false) {
            return null;
        }

        $manufacturer = trim((string)($xml->Manufacturer ?? $manufacturerHint ?? ''));
        $model = trim((string)($xml->Model ?? $modelHint ?? ''));

        // Build channel definitions map from the <Channel> section.
        $channelDefinitions = [];
        if (isset($xml->Channel)) {
            foreach ($xml->Channel as $channelNode) {
                $name = trim((string)$channelNode['Name']);
                if ($name === '') {
                    continue;
                }

                $group = strtoupper(trim((string)$channelNode->Group));
                $channelDefinitions[$name] = [
                    'group' => $group,
                    'name' => $name,
                    'type' => $this->mapQlcChannelType($group, $name),
                    'isTechnical' => $this->isTechnicalChannel($group, $name),
                ];
            }
        }

        $modes = [];
        $modeIndex = 1;

        if (isset($xml->Mode)) {
            foreach ($xml->Mode as $modeNode) {
                $modeName = trim((string)$modeNode['Name']);
                if ($modeName === '') {
                    $modeName = 'Mode ' . $modeIndex;
                }

                $channelsForMode = [];
                $ordered = [];
                foreach ($modeNode->Channel as $channelRef) {
                    $refName = trim((string)$channelRef);
                    $order = isset($channelRef['Number']) ? (int)$channelRef['Number'] : count($ordered);

                    if (!isset($channelDefinitions[$refName])) {
                        continue;
                    }

                    $ordered[] = [
                        'order' => $order,
                        'channel' => [
                            'type' => $channelDefinitions[$refName]['type'],
                            'isTechnical' => $channelDefinitions[$refName]['isTechnical'],
                        ],
                    ];
                }

                usort($ordered, function(array $a, array $b) {
                    return $a['order'] <=> $b['order'];
                });

                foreach ($ordered as $item) {
                    $channelsForMode[] = $item['channel'];
                }

                if (!empty($channelsForMode)) {
                    $modes[] = [
                        'name' => $modeName,
                        'channels' => $channelsForMode,
                    ];
                }
                $modeIndex++;
            }
        }

        $fallbackName = $model !== '' ? $model : ($manufacturer !== '' ? $manufacturer . ' fixture' : 'QLC Fixture');
        $reference = $model !== '' ? $model : ($manufacturer !== '' ? $manufacturer : 'QLC');

        return [
            'fixture' => [
                'name' => $fallbackName,
                'manufacturer' => $manufacturer !== '' ? $manufacturer : 'Unknown',
                'reference' => $reference,
                'modes' => $modes,
            ],
            'manufacturer' => $manufacturer,
            'model' => $model,
        ];
    }

    /**
     * Try to download an official fixture definition from the QLC+ GitHub library.
     */

    /**
     * Map a QLC+ channel group/name to the closest ChannelType.
     */
    private function mapQlcChannelType(string $group, string $name): string
    {
        $groupUpper = strtoupper($group);
        $nameUpper = strtoupper($name);

        if (str_contains($nameUpper, 'DIM') || $groupUpper === 'INTENSITY') {
            return ChannelType::DIMMER->value;
        }
        if (str_contains($nameUpper, 'RED')) {
            return ChannelType::RED->value;
        }
        if (str_contains($nameUpper, 'GREEN')) {
            return ChannelType::GREEN->value;
        }
        if (str_contains($nameUpper, 'BLUE')) {
            return ChannelType::BLUE->value;
        }
        if (str_contains($nameUpper, 'WHITE')) {
            return ChannelType::WHITE->value;
        }
        if (str_contains($nameUpper, 'AMBER')) {
            return ChannelType::AMBER->value;
        }
        if (str_contains($nameUpper, 'UV')) {
            return ChannelType::UV->value;
        }
        if ($groupUpper === 'COLOUR' || $groupUpper === 'COLOR') {
            return ChannelType::COLOR_WHEEL->value;
        }
        if ($groupUpper === 'PAN' || str_contains($nameUpper, 'PAN')) {
            return ChannelType::PAN->value;
        }
        if ($groupUpper === 'TILT' || str_contains($nameUpper, 'TILT')) {
            return ChannelType::TILT->value;
        }
        if ($groupUpper === 'SHUTTER' || str_contains($nameUpper, 'SHUTTER')) {
            return ChannelType::SHUTTER->value;
        }
        if (str_contains($nameUpper, 'ZOOM')) {
            return ChannelType::ZOOM->value;
        }
        if (str_contains($nameUpper, 'FOCUS')) {
            return ChannelType::FOCUS->value;
        }
        if (str_contains($nameUpper, 'IRIS')) {
            return ChannelType::IRIS->value;
        }
        if (str_contains($nameUpper, 'FROST')) {
            return ChannelType::FROST->value;
        }
        if ($groupUpper === 'GOBO' || str_contains($nameUpper, 'GOBO')) {
            return ChannelType::GOBO->value;
        }

        return ChannelType::CONTROL->value;
    }

    /**
     * Flag channels that are likely technical (control/maintenance) rather than scenic.
     */
    private function isTechnicalChannel(string $group, string $name): bool
    {
        $groupUpper = strtoupper($group);
        $nameUpper = strtoupper($name);

        $technicalGroups = ['CONTROL', 'MAINTENANCE', 'SPEED', 'NOFUNCTION', 'NO FUNCTION', 'EFFECTS'];
        foreach ($technicalGroups as $technical) {
            if (str_contains($groupUpper, $technical)) {
                return true;
            }
        }

        return str_contains($nameUpper, 'RESET') || str_contains($nameUpper, 'TEST');
    }
}

