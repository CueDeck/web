<?php
namespace managers;

use config\Connection;
use factories\IFactory;
use factories\SceneFactory;
use gateways\SceneGateway;
use gateways\FixtureGateway;
use gateways\ChannelGateway;

class SceneManager
{
    private SceneGateway $sceneGateway;
    private FixtureGateway $fixtureGateway;
    private ChannelGateway $channelGateway;
    private IFactory $factory;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        
        $this->sceneGateway = new SceneGateway(new Connection($dsn, $user, $passwd));
        $this->fixtureGateway = new FixtureGateway(new Connection($dsn, $user, $passwd));
        $this->channelGateway = new ChannelGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SceneFactory();
    }

    public function getPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $results = $this->sceneGateway->getPaginated($idSpectacle, $offset, $limit);
        $scenes = [];
        foreach($results as $result)
        {
            $scenes[] = $this->factory->create($result);
        }
        return $scenes;
    }

    public function getSceneById(int $idScene)
    {
        $result = $this->sceneGateway->getSceneById($idScene);
        if ($result)
        {
            return $this->factory->create($result);
        }
        return null;
    }

    public function getDetailScene(int $idScene): array
    {
        return $this->sceneGateway->getDetailScene($idScene);
    }
    
    public function getCount(int $idSpectacle): int
    {
        return $this->sceneGateway->getCount($idSpectacle);
    }

    public function postScene(int $idSpectacle, array $scene): string|bool
    {
        return $this->sceneGateway->postScene($idSpectacle, $scene);
    }

    public function putScene(int $idScene, array $scene): void
    {
        $this->sceneGateway->putScene($idScene, $scene);
    }

    public function deleteScene(int $idScene): void
    {
        $this->sceneGateway->deleteScene($idScene);
    }

    public function postFixtureToScene(int $idScene, int $idFixture, int $idMode): void
    {
        $this->fixtureGateway->postFixtureToScene($idScene, $idFixture);
        $channels = $this->channelGateway->getAllChannels($idMode);
        foreach($channels as $channel)
        {
            $this->channelGateway->postConfig($idScene, $channel);
        }
    }

    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void
    {
        $this->fixtureGateway->removeFixtureFromScene($idScene, $idSpectacleFixture);
        $this->channelGateway->deleteConfigBySpectacleFixture($idScene, $idSpectacleFixture);
    }

    public function updateConfig(int $idScene, array $configs): void
    {
        foreach($configs as $idChannel => $value)
        {
            $this->channelGateway->updateConfig($idScene, $idChannel, $value);
        }
    }

    public function updateScene(int $idScene, array $scene)
    {
        $this->sceneGateway->putScene($idScene, $scene);
    }

    public function runScene(int $idScene): void
    {
        $host = "127.0.0.1";
        $port = 6454;
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        $numberOfStep = 50;

        $processManager = new ProcessManager();

        $dmx_value = array_fill(0, 512, [0, false]);
        $scene = $this->getSceneById($idScene);
        $configs = $this->sceneGateway->getValuesConfigScene($idScene);
        foreach($configs as $config)
        {
            $dmx_value[$config['address'] + $config['numChannel']] = 
                [(int)$config['value'], (bool)$config['isTechnical']];
        }

        $sleepTime = $scene->getFadeIn() > 0 ? (int)(($scene->getFadeIn() / $numberOfStep) * 1000) : 0;
        if ($sleepTime == 0)
        {
            for ($i = 0; $i < 512; $i++)
            {
                $dmx_value[$i] = $dmx_value[$i][0];
            }
            $data = $processManager->buildArtNetPacket($dmx_value);
            socket_sendto($sock, $data, strlen($data), 0, $host, $port);
        } else 
        {
            for ($step = 1; $step <= $numberOfStep; $step+=1)
            {
                $frame_data = array_fill(0, 512, [0, false]);
                $ratio = $step /$numberOfStep;

                for ($i = 0; $i < 512; $i++)
                {
                    if ($dmx_value[$i][1])
                    {
                        $frame_data[$i] = $dmx_value[$i][0];
                    } else
                    {
                        $frame_data[$i] = $dmx_value[$i][0]  * $ratio;
                    }
                    
                }

                $data = $processManager->buildArtNetPacket($frame_data);

                socket_sendto($sock, $data, strlen($data), 0, $host, $port);
                usleep($sleepTime);
            }
        }
        usleep($scene->getTime() * 1000000);


        $sleepTime = $scene->getFadeOut() > 0 ? (int)(($scene->getFadeOut() / $numberOfStep) * 1000) : 0;
        if ($sleepTime != 0)
        {
            for ($step = $numberOfStep; $step >= 0; $step-=1)
            {
                $frame_data = array_fill(0, 512, 0);
                $ratio = $step / $numberOfStep;

                for ($i = 0; $i < 512; $i++)
                {
                    if ($dmx_value[$i][1])
                    {
                        $frame_data[$i] = ($step == 0) ? 0 : $dmx_value[$i][0];
                    } else
                    {
                        $frame_data[$i] = $dmx_value[$i][0]  * $ratio;
                    }
                }

                $data = $processManager->buildArtNetPacket($frame_data);
                socket_sendto($sock, $data, strlen($data), 0, $host, $port);
                usleep($sleepTime);
            }
        }

        socket_close($sock);
    }

}