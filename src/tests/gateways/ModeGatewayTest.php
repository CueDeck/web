<?php


use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\ModeGateway;

class ModeGatewayTest extends TestCase
{
    private $mockConnection;
    private $gateway;

    protected function setUp(): void
    {
        $this->mockConnection = $this->createMock(Connection::class);
        
        $this->gateway = new ModeGateway($this->mockConnection);
    }

    public function testGetAllModesReturnsCorrectData(): void
    {
        $idFixture = 42;
        $expectedResults = [
            ['id' => 1, 'name' => 'Eco', 'idFixture' => 42],
            ['id' => 2, 'name' => 'Turbo', 'idFixture' => 42]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("SELECT * FROM Mode where idFixture = :idFixture"),
                $this->equalTo([':idFixture' => [$idFixture, \PDO::PARAM_INT]])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        $actualResults = $this->gateway->getAllModes($idFixture);

        $this->assertEquals($expectedResults, $actualResults);
    }



    public function testPostModeInsertsDataAndReturnsId(): void
    {
        $idFixture = 10;
        $name = "Mode Cinéma";
        $expectedId = "123";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO Mode VALUES (null, :name, :idFixture)"),
                $this->equalTo([
                    ':name' => [$name, \PDO::PARAM_STR],
                    ':idFixture' => [$idFixture, \PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->expects($this->once())
            ->method('lastInsertId')
            ->willReturn($expectedId);

        $result = $this->gateway->postMode($idFixture, $name);

        $this->assertEquals($expectedId, $result);
    }


    public function testPutModeUpdatesDataWithCorrectParameters(): void
    {
        $idMode = 5;
        $newName = "Mode Nuit";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("UPDATE Mode SET name = :name WHERE id = :idMode"),
                $this->equalTo([
                    ':name'   => [$newName, \PDO::PARAM_STR],
                    ':idMode' => [$idMode, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->putMode($idMode, $newName);
    }


    public function testDeleteModeRemovesRecordWithCorrectId(): void
    {
        $idMode = 99;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Mode WHERE id = :idMode"),
                $this->equalTo([':idMode' => [$idMode, \PDO::PARAM_INT]])
            );

        $this->gateway->deleteMode($idMode);
    }
}