<?php

use PHPUnit\Framework\TestCase;
use gateways\ChannelGateway;
use config\Connection;

class ChannelGatewayTest extends TestCase
{
    private $connectionMock;
    private $gateway;

    protected function setUp(): void
    {
        $this->connectionMock = $this->createMock(Connection::class);
        
        $this->gateway = $this->getMockBuilder(ChannelGateway::class)
            ->setConstructorArgs([$this->connectionMock])
            ->onlyMethods(['getLastInsertedId']) 
            ->getMock();
    }

    public function testGetAllChannelsReturnsArrayOfResults(): void
    {
        $idMode = 5;
        $expectedResults = [
            ['id' => 1, 'name' => 'Channel 1', 'idMode' => 5],
            ['id' => 2, 'name' => 'Channel 2', 'idMode' => 5]
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("SELECT * FROM Channel where idMode = :idMode"),
                $this->equalTo([':idMode' => [$idMode, PDO::PARAM_INT]])
            );

        $this->connectionMock->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        $actualResults = $this->gateway->getAllChannels($idMode);

        $this->assertIsArray($actualResults);
        $this->assertCount(2, $actualResults);
        $this->assertEquals($expectedResults, $actualResults);
    }


    public function testPostChannelSuccess(): void
    {
        $idMode = 1;
        $channelData = [
            'type' => 'DMX',
            'isTechnical' => 1,
            'numChannel' => 42
        ];
        $expectedId = "15";

        $this->connectionMock->expects($this->once())
            ->method('executeQuery');

        $this->gateway->expects($this->once())
            ->method('getLastInsertedId')
            ->willReturn($expectedId);

        $result = $this->gateway->postChannel($idMode, $channelData);

        $this->assertEquals($expectedId, $result);
    }

    public function testPostChannelUsesDefaultTechnicalValue(): void
    {
        $idMode = 2;
        $channelData = ['type' => 'LED', 'numChannel' => 10];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->anything(),
                $this->callback(function ($params) {
                    return $params[':isTechnical'][0] === 0;
                })
            );

        $this->gateway->method('getLastInsertedId')->willReturn("16");

        $this->gateway->postChannel($idMode, $channelData);
    }


    public function testPostConfigInsertsWithCorrectConstants(): void
    {
        $idScene = 123;
        $channel = ['id' => 456];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO Configuration VALUES (:idScene, :idChannel, 0)"),
                $this->equalTo([
                    ':idScene'   => [123, PDO::PARAM_INT],
                    ':idChannel' => [456, PDO::PARAM_INT]
                ])
            );

        $this->gateway->postConfig($idScene, $channel);
    }


    public function testDeleteConfigBySpectacleFixtureCallsExecuteWithCorrectParams(): void
    {
        $idScene = 10;
        $idSpectacleFixture = 55;

        

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'DELETE FROM Configuration') && 
                        str_contains($query, 'sf.id = :idSpectacleFixture');
                }),
                $this->equalTo([
                    ':idScene' => [$idScene, PDO::PARAM_INT],
                    ':idSpectacleFixture' => [$idSpectacleFixture, PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteConfigBySpectacleFixture($idScene, $idSpectacleFixture);
    }

    public function testPutChannelUpdatesCorrectRow(): void
    {
        $idChannel = 88;
        $channelData = [
            'type' => 'Laser',
            'isTechnical' => 0,
            'numChannel' => 5
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->logicalAnd(
                    $this->stringContains("UPDATE Channel SET"),
                    $this->stringContains("WHERE id = :idChannel")
                ),
                $this->equalTo([
                    ':type'        => ['Laser', PDO::PARAM_STR],
                    ':isTechnical' => [0, PDO::PARAM_BOOL],
                    ':numChannel'  => [5, PDO::PARAM_INT],
                    ':idChannel'   => [88, PDO::PARAM_INT]
                ])
            );

        $this->gateway->putChannel($idChannel, $channelData);
    }

    public function testDeleteChannelCallsExecuteWithCorrectId(): void
    {
        $idChannel = 99;

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Channel WHERE id = :idChannel"),
                $this->equalTo([
                    ':idChannel' => [99, PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteChannel($idChannel);
    }

    public function testUpdateConfigCorrectlyBindsAllParameters(): void
    {
        $idScene = 10;
        $idChannel = 20;
        $value = 255;

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("UPDATE Configuration SET value = :value WHERE idScene = :idScene AND idChannel = :idChannel"),
                $this->equalTo([
                    ':value'     => [255, PDO::PARAM_INT],
                    ':idScene'   => [10, PDO::PARAM_INT],
                    ':idChannel' => [20, PDO::PARAM_INT]
                ])
            );

        $this->gateway->updateConfig($idScene, $idChannel, $value);
    }


    public function testGetSpectacleFixtureConfigReturnsData(): void
    {
        $idSpectacleFixture = 7;
        $mockedDbRows = [
            ['id' => 101, 'type' => 'Dimmer', 'value' => 255],
            ['id' => 102, 'type' => 'Pan', 'value' => 128]
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT c.*, sfc.value FROM Channel c"),
                $this->equalTo([
                    ':idSpectacleFixture' => [7, PDO::PARAM_INT] 
                ])
            );

        $this->connectionMock->expects($this->once())
            ->method('getResults')
            ->willReturn($mockedDbRows);

        $results = $this->gateway->getSpectacleFixtureConfig($idSpectacleFixture);

        $this->assertIsArray($results);
        $this->assertCount(2, $results);
        $this->assertEquals($mockedDbRows, $results);
    }


    public function testPostConfigSpectacleFixtureInsertsWithCorrectParams(): void
    {
        $idSpectacleFixture = 101;
        $idChannel = 202;
        $value = 127;

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO SpectacleFixtureConfiguration VALUES (:idSpectacleFixture, :idChannel, :value)"),
                $this->equalTo([
                    ':idSpectacleFixture' => [101, PDO::PARAM_INT],
                    ':idChannel'          => [202, PDO::PARAM_INT],
                    ':value'              => [127, PDO::PARAM_INT]
                ])
            );

        $this->gateway->postConfigSpectacleFixture($idSpectacleFixture, $idChannel, $value);
    }



    public function testUpdateConfigSpectacleFixtureUpdatesCorrectValue(): void
    {
        $idSpectacleFixture = 50;
        $idChannel = 5;
        $newValue = 200;

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, "UPDATE SpectacleFixtureConfiguration SET value = :value") &&
                        str_contains($query, "WHERE idSpectacleFixture = :idSpectacleFixture AND idChannel = :idChannel");
                }),
                $this->equalTo([
                    ':value'              => [200, PDO::PARAM_INT],
                    ':idSpectacleFixture' => [50, PDO::PARAM_INT],
                    ':idChannel'          => [5, PDO::PARAM_INT]
                ])
            );

        $this->gateway->updateConfigSpectacleFixture($idSpectacleFixture, $idChannel, $newValue);
    }
}