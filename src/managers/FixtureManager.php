<?php
namespace managers;

use gateways\FixtureGateway;
use gateways\ChannelGateway;
use gateways\ModeGateway;
use config\Connection;
use factories\FixtureFactory;
use factories\ChannelFactory;

class FixtureManager
{
    private FixtureGateway $fGateway;
    private ModeGateway $mGateway;
    private ChannelGateway $cGateway;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        $this->fGateway = new FixtureGateway(new Connection($dsn, $user, $passwd));
        $this->mGateway = new ModeGateway(new Connection($dsn, $user, $passwd));
        $this->cGateway = new ChannelGateway(new Connection($dsn, $user, $passwd));
    }

    public function getPaginated(int $offset, int $limit): array
    {
        $result = $this->fGateway->getPaginated($_SESSION['id'], $offset, $limit);
        $fFactory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res){
            $fixtures[] = $fFactory->create($res);
        }
        return $fixtures;
    }

    //retourne la fixture + ses model mappé en json pour le js
    public function getById(int $idFixture)
    {
        $result = $this->fGateway->getById($idFixture);
        $fFactory = new FixtureFactory();
        $fixture = $fFactory->create($result[0]);
        $modesData = $this->mGateway->getAllModes($fixture->getId());
        $i = 0;
        foreach($modesData as $mode)
        {
            $channelsData = $this->cGateway->getAllChannels($mode['id']);
            $modesData[$i]['channelCount'] = count($channelsData);
            $modesData[$i]['channel'] = $channelsData;
            $i++;
        }
        return ['fixture' => $fixture, 'modes' => $modesData];
    }

    //renvoit un tableau de donnée non tranformé en objet
    public function getAllModes(int $idFixture): array
    {
        return $this->mGateway->getAllModes($idFixture);
    }

    public function getCount(): int
    {
        return $this->fGateway->getCount($_SESSION['id']);
    }

    public function getFixturesBySpectacleId(int $idSpectacle): array
    {
        $result =  $this->fGateway->getFixturesBySpectacleId($idSpectacle);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
        {
            $fixtures[] = [$factory->create($res), 'model' => $res['mName']];

        }
        return $fixtures;
    }

    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        $result =  $this->fGateway->getFixtureNotInScene($idScene, $idSpectacle);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
        {
            $fixtures[] = [$factory->create($res), 'model' => ['id' => $res['mId'], 'name' => $res['mName']]];
        }
        return $fixtures;
    }

    public function getFixtureInScene(int $idScene): array
    {
        $result =  $this->fGateway->getFixtureInScene($idScene);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
        {
            $fixtures[] = [$factory->create($res), 'model' => ['id' => $res['mId'], 'name' => $res['mName']]];
        }
        return $fixtures;
    }

    public function postFixture(array $fixture): string|bool
    {
        $fId = $this->fGateway->postFixture($fixture);
        if($fId){
            $fId = (int)$fId;
            foreach($fixture['modes'] as $mode)
            {
                $mId = $this->mGateway->postMode($fId, $mode['name']);
                if ($mId)
                {
                    $mId = (int)$mId;
                    $numChannel = 0;
                    foreach($mode['channels'] as $channel)
                    {
                        $channel['numChannel'] = $numChannel;
                        $this->cGateway->postChannel($mId, $channel);
                        $numChannel++;
                    }
                }
                
            }
        }
        if($fId){
            $this->fGateway->postUserFixture($_SESSION['id'], $fId);
        }
        return $fId;
    }

    public function putFixture(int $idFixture, array $fixture): void
    {
        $this->fGateway->putFixture($idFixture, $fixture);


        $existingModes = $this->mGateway->getAllModes($idFixture); // Récupère les modes actuels en base
        $existingModeIds = array_column($existingModes, 'id');
        $postedModeIds = array_filter(array_column($fixture['modes'], 'id'));

        // Supprimer les modes qui ne sont plus dans le formulaire
        foreach ($existingModeIds as $existingId)
            {
            if (!in_array($existingId, $postedModeIds))
            {
                $this->mGateway->deleteMode($existingId);
            }
        }

        foreach($fixture['modes'] as $mode)
        {
            if(isset($mode['id'])) 
            {
                $this->mGateway->putMode($mode['id'], $mode['name']);
                $idMode = $mode['id'];
            } else 
            {
                $idMode = $this->mGateway->postMode($idFixture, $mode['name']);
            }
            
            // Gérer les CANAUX du mode
            $this->handleChannelsUpdate($idMode, $mode['channels'] ?? []);
        }
    }

    private function handleChannelsUpdate(int $idMode, array $postedChannels)
    {
        $existingChannels = $this->cGateway->getAllChannels($idMode); //Récupère les channels actuels en base
        $existingChannelIds = array_column($existingChannels, 'id');
        $postedChannelIds = array_filter(array_column($postedChannels, 'id'));

        // Supprimer les canaux retirés
        foreach ($existingChannelIds as $existingId)
        {
            if (!in_array($existingId, $postedChannelIds))
            {
                $this->cGateway->deleteChannel($existingId);
            }
        }

        // Update ou Insert des canaux restants
        foreach ($postedChannels as $index => $channel)
        {
            $channel['numChannel'] = $index;
            if (isset($channel['id']))
            {
                $this->cGateway->putChannel($channel['id'], $channel);
            } else 
            {
                $this->cGateway->postChannel($idMode, $channel);
            }
        }
    }

    public function deleteFixture(int $idFixture): void
    {
        $this->fGateway->deleteFixture($idFixture);
    }

    public function getSpectacleFixtureCongig(int $idSpectacleFixture) : array
    {
        $result = $this->cGateway->getSpectacleFixtureConfig($idSpectacleFixture);
        $channelFactory = new ChannelFactory();
        $config = [];
        foreach($result as $channel)
        {
            $config[] = $channelFactory->create($channel);
        }
        return $config;
    }

    public function putSpectacleFixtureConfig(int $idSpectacleFixture, array $configs): void
    {
        foreach($configs as $idChannel => $value)
        {
            $this->cGateway->updateConfigSpectacleFixture($idSpectacleFixture, (int)$idChannel, (int)$value);
        }
    }

    public function runFixture(int $idFixture): void 
    {
        $host = "127.0.0.1";
        $port = 6454;
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);

        $processManager = new ProcessManager();
        $dmx_value = array_fill(0, 512, 0);
        $configs = $this->fGateway->getValuesConfigSpectacleFixture($idFixture);
        foreach($configs as $config)
        {
            $dmx_value[$config['address'] + $config['numChannel']] = (int)$config['value'];
        }
        $data = $processManager->buildArtNetPacket($dmx_value);
        socket_sendto($sock, $data, strlen($data), 0, $host, $port);
        socket_close($sock);
    }
}