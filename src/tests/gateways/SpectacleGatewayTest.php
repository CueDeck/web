<?php

use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\SpectacleGateway;

class SpectacleGatewayTest extends TestCase
{
    private $mockConnection;
    private $gateway;

    protected function setUp(): void
    {
        $this->mockConnection = $this->createMock(Connection::class);
        $this->gateway = new SpectacleGateway($this->mockConnection);
    }

    public function testGetAllSpectaclesSendsCorrectQueryAndParameters()
    {
        $idUser = 42;
        $index = 10;
        $count = 5;
        $expectedResults = [
            ['id' => 1, 'nom' => 'Le Roi Lion'],
            ['id' => 2, 'nom' => 'Mamma Mia']
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'SELECT * FROM Spectacle') && 
                           str_contains($query, 'LIMIT :count OFFSET :index');
                }),
                $this->equalTo([
                    ':idUser' => [$idUser, PDO::PARAM_INT],
                    ':index'  => [$index, PDO::PARAM_INT],
                    ':count'  => [$count, PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        $actualResults = $this->gateway->getAllSpectacles($idUser, $index, $count);

        $this->assertEquals($expectedResults, $actualResults);
    }



    public function testGetCountReturnsInteger()
    {
        $idUser = 7;
        $mockDbResult = [
            ['count' => '12']
        ];
        $expectedInt = 12;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('SELECT COUNT(*)'),
                $this->equalTo([':idUser' => [$idUser, PDO::PARAM_INT]])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockDbResult);

        $result = $this->gateway->getCount($idUser);

        $this->assertIsInt($result, "La méthode doit retourner un entier.");
        $this->assertEquals($expectedInt, $result);
    }



    public function testGetSpectacleByIdReturnsDataWhenFound()
    {
        $idSpectacle = 101;
        $mockData = [
            ['id' => 101, 'nom' => 'Casse-Noisette', 'lieu' => 'Opéra']
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('WHERE id = :idSpectacle'),
                $this->equalTo([':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockData);

        $result = $this->gateway->getSpectacleById($idSpectacle);

        $this->assertCount(1, $result);
        $this->assertEquals('Casse-Noisette', $result[0]['nom']);
    }

    public function testGetSpectacleByIdReturnsEmptyArrayWhenNotFound()
    {
        $idSpectacle = 999;
        
        $this->mockConnection->method('getResults')
            ->willReturn([]);

        $result = $this->gateway->getSpectacleById($idSpectacle);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }




    public function testPostSpectacleReturnsLastInsertedIdOnSuccess()
    {
        $spectacleName = "Le Lac des Cygnes";
        $expectedId = "45"; 

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('INSERT INTO Spectacle'),
                $this->equalTo([':name' => [$spectacleName, PDO::PARAM_STR]])
            );

        $this->mockConnection->expects($this->once())
            ->method('lastInsertId') 
            ->willReturn($expectedId);

        $result = $this->gateway->postSpectacle($spectacleName);

        $this->assertEquals($expectedId, $result);
    }



    public function testPostUserSpectacleSendsCorrectParameters()
    {
        $idUser = 123;
        $idSpectacle = 456;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'INSERT INTO UserSpectacle') &&
                        str_contains($query, ':idUser') &&
                        str_contains($query, ':idSpectacle');
                }),
                $this->equalTo([
                    ':idUser' => [$idUser, PDO::PARAM_INT],
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        $this->gateway->postUserSpectacle($idUser, $idSpectacle);
    }



    public function testDeleteSpectacleSendsCorrectQuery()
    {
        $idSpectacle = 88;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Spectacle WHERE id = :idSpectacle"),
                $this->equalTo([
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteSpectacle($idSpectacle);
        
    }



    public function testPutSpectacleUpdatesCorrectly()
    {
        $idSpectacle = 25;
        $newName = "Le Fantôme de l'Opéra";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('UPDATE Spectacle SET name = :name WHERE id = :idSpectacle'),
                $this->equalTo([
                    ':name' => [$newName, PDO::PARAM_STR],
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        $this->gateway->putSpectacle($idSpectacle, $newName);
    }
}