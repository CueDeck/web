<?php

namespace managers;

use factories\SpectacleFactory;
use factories\IFactory;
use gateways\SpectacleGateway;
use gateways\FixtureGateway;
use gateways\ChannelGateway;
use gateways\SequenceGateway;
use config\Connection;

class SpectacleManager
{
    private SpectacleGateway $spectacleGateway;
    private FixtureGateway $fixtureGateway;
    private ChannelGateway $channelGateway;
    private SequenceGateway $sequenceGateway;
    private IFactory $factory;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        
        $this->spectacleGateway = new SpectacleGateway(new Connection($dsn, $user, $passwd));
        $this->fixtureGateway = new FixtureGateway(new Connection($dsn, $user, $passwd));
        $this->channelGateway = new ChannelGateway(new Connection($dsn, $user, $passwd));
        $this->sequenceGateway = new SequenceGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SpectacleFactory();
    }

    public function getAllSpectacles(int $index, int $count): array
    {
        $results = $this->spectacleGateway->getAllSpectacles($_SESSION['id'], $index, $count);
        $spectacles = [];
        foreach($results as $result)
        {
            $spectacles[] = $this->factory->create($result);
        }
        return $spectacles;
    }

    public function getCountSpectacles(): int
    {
        return $this->spectacleGateway->getCount($_SESSION['id'], 0, PHP_INT_MAX);
    }

    public function getSpectacleById(int $idSpectacle)
    {
        $result = $this->spectacleGateway->getSpectacleById($idSpectacle);
        return $this->factory->create($result[0]);
    }

    public function postSpectacle(string $name): string|bool
    {
        $sId = $this->spectacleGateway->postSpectacle($name);
        if($sId != false)
        {
            $this->spectacleGateway->postUserSpectacle($_SESSION['id'], (int)$sId);
        }
        return $sId;
    }

    public function deleteSpectacle(int $idSpectacle): void
    {
        $this->spectacleGateway->deleteSpectacle($idSpectacle);
    }

    public function putSpectacle(int $idSpectacle, string $name): void
    {
        $this->spectacleGateway->putSpectacle($idSpectacle, $name);
    }

    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void
    {
        $idSpectacleFixture = $this->fixtureGateway->postFixtureToSpectacle($idSpectacle, $idMode, $address);
        if ($idSpectacleFixture != false)
        {
            $channels = $this->channelGateway->getAllChannels($idMode);
            foreach($channels as $channel)
            {
                $this->channelGateway->postConfigSpectacleFixture($idSpectacleFixture, $channel['id'], 0);
            }
        }
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $this->fixtureGateway->deleteFixtureFromSpectacle($idFixture);
    }

    public function updateSequencePlaceInSpectacle(int $idSpectacle, int $place): void
    {
        $this->sequenceGateway->updateSequencePlaceInSpectacle($idSpectacle, $place);
    }
}