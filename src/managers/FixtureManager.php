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

    public function getById(int $idFixture) {
        $result = $this->fGateway->getById($idFixture);
        $fFactory = new FixtureFactory();
        $fixture = $fFactory->create($result[0]);
        $modesData = $this->mGateway->getAllModes($fixture->getId());
        $modes = [];
        foreach($modesData as $mode){
            $mFactory = new ModeFactory();
            $mode = $mFactory->create($mode);
            $channelsData = $this->cGateway->getAllChannels($mode->getId());
            $cFactory = new ChannelFactory();
            $channels = [];
            foreach($channelsData as $channel){
                $channels[] = $cFactory->create($channel);
            }
            $mode->setElements($channels);
            $modes[] = $mode;
        }
        $fixture->setElements($modes);
        return $fixture;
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

    public function postFixture(array $fixture): string|bool {
        $fId = $this->fGateway->postFixture($fixture);
        if($fId != false){
            $fId = (int)$fId;
            foreach($fixture['modes'] as $mode){
                $mId = $this->mGateway->postMode($fId, $mode['name']);
                if ($mId != false) {
                    $mId = (int)$mId;
                    $numChannel = 1;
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
}
            