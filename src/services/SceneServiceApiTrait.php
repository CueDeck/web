<?php
namespace services;

use factories\SceneFactory;


trait SceneServiceApiTrait
{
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
            $channels = [];
            foreach ($data['channels'] as $channel) {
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

            // Sort by address then by channel number so the UI receives a stable order
            usort($channels, function($a, $b) {
                if ($a['address'] === $b['address']) {
                    return $a['numChannel'] <=> $b['numChannel'];
                }
                return $a['address'] <=> $b['address'];
            });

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
            '$type' => "scene",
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
        $this->deleteUrl($this->apiUrl . "scene/$idScene/fixtures/$idSpectacleFixture");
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
            '$type' => "scene",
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
}
