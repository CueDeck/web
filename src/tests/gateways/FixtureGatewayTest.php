<?php

use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\FixtureGateway;


class FixtureGatewayTest extends TestCase
{
    private $mockConnection;
    private $gateway;

    protected function setUp(): void
    {
        $this->mockConnection = $this->createMock(Connection::class);
        
        $this->gateway = new FixtureGateway($this->mockConnection);
    }

    public function testGetPaginatedCallsExecuteQueryWithCorrectParameters(): void
    {
        $idUser = 42;
        $offset = 10;
        $limit = 5;
        $expectedResults = [['id' => 1, 'name' => 'Fixture 1']];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'SELECT f.* FROM Fixture f') && 
                           str_contains($query, 'LIMIT :limit OFFSET :offset');
                }),
                $this->equalTo([
                    ':offset' => [$offset, \PDO::PARAM_INT],
                    ':limit' => [$limit, \PDO::PARAM_INT],
                    ':idUser' => [$idUser, \PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($expectedResults);

        $results = $this->gateway->getPaginated($idUser, $offset, $limit);

        $this->assertEquals($expectedResults, $results);
    }

    public function testGetByIdReturnsExpectedArray(): void
    {
        $idFixture = 123;
        $expectedData = [
            'id' => 123,
            'name' => 'Concert de Jazz',
            'idSpectacle' => 1
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("SELECT * FROM Fixture where id = :idFixture"),
                $this->equalTo([':idFixture' => [$idFixture, \PDO::PARAM_INT]])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($expectedData);

        $result = $this->gateway->getById($idFixture);

        $this->assertEquals($expectedData, $result);
    }

    public function testGetByIdReturnsEmptyArrayWhenNotFound(): void
    {
        $idFixture = 999;

        $this->mockConnection->method('getResults')
            ->willReturn([]);

        $result = $this->gateway->getById($idFixture);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }


    public function testGetCountReturnsCorrectInteger(): void
    {
        $idUser = 7;
        $dbResult = [
            0 => ['count' => "15"]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'SELECT COUNT(*) as count');
                }),
                $this->equalTo([':idUser' => [$idUser, \PDO::PARAM_INT]])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($dbResult);

        $count = $this->gateway->getCount($idUser);

        $this->assertIsInt($count);
        $this->assertEquals(15, $count);
    }

    public function testGetCountReturnsZeroWhenNoFixtures(): void
    {
        $idUser = 99;
        $dbResult = [
            0 => ['count' => "0"]
        ];

        $this->mockConnection->method('getResults')
            ->willReturn($dbResult);

        $count = $this->gateway->getCount($idUser);

        $this->assertEquals(0, $count);
    }



    public function testGetFixturesBySpectacleIdReturnsData(): void
    {
        $idSpectacle = 5;
        $mockDbRows = [
            [
                'id' => 10,
                'name' => 'Lyre Spot 700',
                'manufacturer' => 'Robe',
                'reference' => 'RS700',
                'mName' => 'Mode 16ch',
                'address' => 1
            ],
            [
                'id' => 11,
                'name' => 'LED Wash',
                'manufacturer' => 'Martin',
                'reference' => 'Mac Aura',
                'mName' => 'Standard',
                'address' => 17
            ]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'JOIN Mode m ON f.id = m.idFixture') &&
                           str_contains($query, 'JOIN SpectacleFixture sf ON m.id = sf.idMode') &&
                           str_contains($query, 'sf.idSpectacle = :idSpectacle');
                }),
                $this->equalTo([':idSpectacle' => [$idSpectacle, \PDO::PARAM_INT]])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($mockDbRows);

        $results = $this->gateway->getFixturesBySpectacleId($idSpectacle);

        $this->assertCount(2, $results);
        $this->assertEquals('Lyre Spot 700', $results[0]['name']);
        $this->assertEquals('Standard', $results[1]['mName']);
        $this->assertArrayHasKey('address', $results[0]);
    }

    public function testGetFixturesBySpectacleIdReturnsEmptyWhenNoneFound(): void
    {
        $idSpectacle = 999;

        $this->mockConnection->method('getResults')
            ->willReturn([]);

        $results = $this->gateway->getFixturesBySpectacleId($idSpectacle);

        $this->assertIsArray($results);
        $this->assertEmpty($results);
    }


    public function testGetFixtureNotInSceneCallsExecuteQueryWithCorrectSql(): void
    {
        $idScene = 101;
        $idSpectacle = 50;
        $mockResults = [
            ['id' => 1, 'name' => 'Spot 1', 'mId' => 10, 'mName' => 'Standard', 'address' => 1]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'WHERE NOT EXISTS') &&
                           str_contains($query, 'sf2.idScene = :idScene') &&
                           str_contains($query, 'sf.idSpectacle = :idSpectacle') &&
                           str_contains($query, 'sf2.idSpectacleFixture = sf.id');
                }),
                $this->equalTo([
                    ':idSpectacle' => [$idSpectacle, \PDO::PARAM_INT],
                    ':idScene' => [$idScene, \PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($mockResults);

        $results = $this->gateway->getFixtureNotInScene($idScene, $idSpectacle);

        $this->assertCount(1, $results);
        $this->assertEquals('Spot 1', $results[0]['name']);
        $this->assertEquals(10, $results[0]['mId']);
    }

    public function testGetFixtureNotInSceneReturnsEmptyWhenAllAreInScene(): void
    {
        $idScene = 1;
        $idSpectacle = 1;

        $this->mockConnection->method('getResults')
            ->willReturn([]);

        $results = $this->gateway->getFixtureNotInScene($idScene, $idSpectacle);

        $this->assertIsArray($results);
        $this->assertEmpty($results);
    }



    public function testPostFixtureInsertsDataAndReturnsId(): void
    {
        $fixtureData = [
            'name' => 'Mega Poutre 3000',
            'manufacturer' => 'Showtec',
            'reference' => 'SH-3000'
        ];
        $expectedId = "42";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("INSERT INTO Fixture"),
                $this->anything()
            );

        $this->mockConnection->method('lastInsertId')
            ->willReturn($expectedId);

        $result = $this->gateway->postFixture($fixtureData);

        $this->assertEquals($expectedId, $result);
    }


    public function testPostUserFixtureInsertsCorrectIds(): void
    {
        $idUser = 10;
        $idFixture = 500;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'INSERT INTO UserFixture') && 
                           str_contains($query, ':idUser') && 
                           str_contains($query, ':idFixture');
                }),
                $this->equalTo([
                    ':idUser' => [$idUser, \PDO::PARAM_INT],
                    ':idFixture' => [$idFixture, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->postUserFixture($idUser, $idFixture);
    }




    public function testPutFixtureUpdatesDataCorrectly(): void
    {
        $idFixture = 55;
        $updateData = [
            'name' => 'Nouveau Nom',
            'manufacturer' => 'Clay Paky',
            'reference' => 'Sharpy'
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'UPDATE Fixture SET') && 
                           str_contains($query, 'WHERE id = :idFixture');
                }),
                $this->equalTo([
                    ':name' => [$updateData['name'], \PDO::PARAM_STR],
                    ':manufacturer' => [$updateData['manufacturer'], \PDO::PARAM_STR],
                    ':reference' => [$updateData['reference'], \PDO::PARAM_STR],
                    ':idFixture' => [$idFixture, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->putFixture($idFixture, $updateData);
    }



    public function testDeleteFixtureCallsExecuteQueryWithCorrectId(): void
    {
        $idFixture = 88;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'DELETE FROM Fixture') && 
                           str_contains($query, 'WHERE id = :idFixture');
                }),
                $this->equalTo([
                    ':idFixture' => [$idFixture, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteFixture($idFixture);
    }



    public function testPostFixtureToSpectacleInsertsAndReturnsId(): void
    {
        $idSpectacle = 10;
        $idMode = 5;
        $address = 101;
        $expectedLastId = "150";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("INSERT INTO SpectacleFixture"),
                $this->equalTo([
                    ':idSpectacle' => [$idSpectacle, \PDO::PARAM_INT],
                    ':idMode' => [$idMode, \PDO::PARAM_INT],
                    ':address' => [$address, \PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->method('lastInsertId') 
            ->willReturn($expectedLastId);

        $result = $this->gateway->postFixtureToSpectacle($idSpectacle, $idMode, $address);

        $this->assertEquals($expectedLastId, $result);
    }



    public function testDeleteFixtureFromSpectacleCallsExecuteQuery(): void
    {
        $idFixtureInSpectacle = 202;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'DELETE FROM SpectacleFixture') && 
                           str_contains($query, 'WHERE id = :idFixture');
                }),
                $this->equalTo([
                    ':idFixture' => [$idFixtureInSpectacle, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteFixtureFromSpectacle($idFixtureInSpectacle);
    }



    public function testPostFixtureToSceneInsertsRelation(): void
    {
        $idScene = 10;
        $idFixture = 500;
        $expectedReturn = "true";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'INSERT INTO Scene_spectacleFixture') &&
                           str_contains($query, ':idScene') &&
                           str_contains($query, ':idFixture');
                }),
                $this->equalTo([
                    ':idScene' => [$idScene, \PDO::PARAM_INT],
                    ':idFixture' => [$idFixture, \PDO::PARAM_INT]
                ])
            );

        $this->mockConnection->method('lastInsertId')
            ->willReturn($expectedReturn);

        $result = $this->gateway->postFixtureToScene($idScene, $idFixture);

        $this->assertEquals($expectedReturn, $result);
    }


    public function testRemoveFixtureFromSceneCallsExecuteQueryWithBothIds(): void
    {
        $idScene = 42;
        $idSpectacleFixture = 150;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'DELETE FROM Scene_spectacleFixture') && 
                           str_contains($query, 'idScene = :idScene') &&
                           str_contains($query, 'idSpectacleFixture = :idSpectacleFixture');
                }),
                $this->equalTo([
                    ':idScene' => [$idScene, \PDO::PARAM_INT],
                    ':idSpectacleFixture' => [$idSpectacleFixture, \PDO::PARAM_INT]
                ])
            );

        $this->gateway->removeFixtureFromScene($idScene, $idSpectacleFixture);
        
    }



    public function testGetValuesConfigSpectacleFixtureReturnsFormattedData(): void
    {
        $idSpectacleFixture = 42;
        $mockDbData = [
            ['address' => 1, 'numChannel' => 1, 'value' => 255],
            ['address' => 1, 'numChannel' => 2, 'value' => 128], 
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'JOIN SpectacleFixtureConfiguration sfc') && 
                           str_contains($query, 'JOIN Channel c') &&
                           str_contains($query, 'WHERE sf.id = :idSpectacleFixture');
                }),
                $this->equalTo([':idSpectacleFixture' => [$idSpectacleFixture, \PDO::PARAM_INT]])
            );

        $this->mockConnection->method('getResults')
            ->willReturn($mockDbData);

        $results = $this->gateway->getValuesConfigSpectacleFixture($idSpectacleFixture);

        $this->assertCount(2, $results);
        $this->assertEquals(255, $results[0]['value']);
        $this->assertEquals(2, $results[1]['numChannel']);
    }
}