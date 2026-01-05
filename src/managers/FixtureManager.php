<?php
namespace managers;

use gateways\FixtureGateway;
use gateways\ChannelGateway;
use gateways\ModeGateway;
use config\Connection;
use factories\FixtureFactory;
use factories\ModeFactory;
use factories\ChannelFactory;

class FixtureManager {
    private FixtureGateway $fGateway;
    private ModeGateway $mGateway;
    private ChannelGateway $cGateway;

    public function __construct(){
        global $dsn, $user, $passwd;
        $this->fGateway = new FixtureGateway(new Connection($dsn, $user, $passwd));
        $this->mGateway = new ModeGateway(new Connection($dsn, $user, $passwd));
        $this->cGateway = new ChannelGateway(new Connection($dsn, $user, $passwd));
    }

    public function getPaginated(int $offset, int $limit): array {
        $result = $this->fGateway->getPaginated($_SESSION['id'], $offset, $limit);
        $fFactory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res){
            $fixtures[] = $fFactory->create($res);
        }
        return $fixtures;
    }

    //retourne la fixture + ses model mappé en json pour le js
    public function getById(int $idFixture) {
        $result = $this->fGateway->getById($idFixture);
        $fFactory = new FixtureFactory();
        $fixture = $fFactory->create($result[0]);
        $modesData = $this->mGateway->getAllModes($fixture->getId());
        $i = 0;
        foreach($modesData as $mode){
            $channelsData = $this->cGateway->getAllChannels($mode['id']);
            $modesData[$i]['channelCount'] = count($channelsData);
            $modesData[$i]['channel'] = $channelsData;
            $i++;
        }
        return ['fixture' => $fixture, 'modes' => $modesData];
    }

    //renvoit un tableau de donnée non tranformé en objet
    public function getAllModes(int $idFixture): array {
        return $this->mGateway->getAllModes($idFixture);
    }

    public function getCount(): int {
        return $this->fGateway->getCount($_SESSION['id']);
    }

    public function getFixturesBySpectacleId(int $idSpectacle): array {
        $result =  $this->fGateway->getFixturesBySpectacleId($idSpectacle);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
            $fixtures[] = [$factory->create($res), 'model' => $res['mName']];
        return $fixtures;
    }

    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array {
        $result =  $this->fGateway->getFixtureNotInScene($idScene, $idSpectacle);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
            $fixtures[] = [$factory->create($res), 'model' => ['id' => $res['mId'], 'name' => $res['mName']]];
        return $fixtures;
    }

    public function getFixtureInScene(int $idScene): array {
        $result =  $this->fGateway->getFixtureInScene($idScene);
        $factory = new FixtureFactory();
        $fixtures = [];
        foreach($result as $res)
            $fixtures[] = [$factory->create($res), 'model' => ['id' => $res['mId'], 'name' => $res['mName']]];
        return $fixtures;
    }

    public function postFixture(array $fixture): string|bool {
        $fId = $this->fGateway->postFixture($fixture);
        if($fId != false){
            $fId = (int)$fId;
            foreach($fixture['modes'] as $mode){
                $mId = $this->mGateway->postMode($fId, $mode['name']);
                if ($mId != false) {
                    $mId = (int)$mId;
                    $numChannel = 0;
                    foreach($mode['channels'] as $channel){
                        $channel['numChannel'] = $numChannel;
                        $this->cGateway->postChannel($mId, $channel);
                        $numChannel++;
                    }
                }
                
            }
        }
        if($fId != false){
            $this->fGateway->postUserFixture($_SESSION['id'], $fId);
        }
        return $fId;
    }

    public function putFixture(int $idFixture, array $fixture): void {
        $this->fGateway->putFixture($idFixture, $fixture);
        foreach($fixture['modes'] as $mode){
            $this->mGateway->putMode($mode['id'], $mode['name']);
            foreach($mode['channels'] as $channel){
                if(isset($channel['id'])){
                    $this->cGateway->putChannel($channel['id'], $channel);
                } else {
                    $this->cGateway->postChannel($mode['id'], $channel);
                }
            }
        }
    }

    public function deleteFixture(int $idFixture): void {
        $this->fGateway->deleteFixture($idFixture);
    }

    public function getSpectacleFixtureCongig(int $idSpectacleFixture) : array {
        $result = $this->fGateway->getSpectacleFixtureConfig($idSpectacleFixture);
        $channelFactory = new ChannelFactory();
        $config = [];
        foreach($result as $channel){
            $config[] = $channelFactory->create($channel);
        }
        return $config;
    }
}
            