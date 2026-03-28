<?php

use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\SceneGateway;

class SceneGatewayTest extends TestCase
{
    private $mockConnection;
    private $gateway;

    protected function setUp(): void
    {
        $this->mockConnection = $this->createMock(Connection::class);
        
        $this->gateway = new SceneGateway($this->mockConnection);
    }

    public function testGetPaginatedSendsCorrectQueryAndParameters()
    {
        $idSpectacle = 5;
        $offset = 10;
        $limit = 20;
        $expectedResults = [['id' => 1, 'nom' => 'Scène Nord']];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT * FROM Scene WHERE idSpectacle = :idSpectacle"),
                $this->callback(function ($params) use ($idSpectacle, $offset, $limit) {
                    return $params[':offset'] === [$offset, PDO::PARAM_INT] &&
                           $params[':limit'] === [$limit, PDO::PARAM_INT] &&
                           $params[':idSpectacle'] === [$idSpectacle, PDO::PARAM_INT];
                })
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        $actualResults = $this->gateway->getPaginated($idSpectacle, $offset, $limit);

        $this->assertEquals($expectedResults, $actualResults);
    }


    public function testGetCountReturnsCorrectInteger()
    {
        $idSpectacle = 42;
        
        $mockDbResult = [
            ['count' => '15'] 
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT COUNT(*) as count FROM Scene"),
                $this->callback(function ($params) use ($idSpectacle) {
                    return $params[':idSpectacle'] === [$idSpectacle, PDO::PARAM_INT];
                })
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockDbResult);

        $result = $this->gateway->getCount($idSpectacle);

        $this->assertIsInt($result);
        $this->assertEquals(15, $result);
    }


    public function testGetSceneByIdReturnsSingleArrayWhenFound()
    {
        $idScene = 10;
        $dbResult = [
            ['id' => 10, 'nom' => 'Main Stage', 'capacite' => 5000]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("WHERE id = :idScene"),
                [':idScene' => [$idScene, PDO::PARAM_INT]]
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($dbResult);

        $result = $this->gateway->getSceneById($idScene);

        $this->assertIsArray($result);
        $this->assertEquals('Main Stage', $result['nom']);
    }


    public function testGetSceneByIdReturnsNullWhenNotFound()
    {
        $idScene = 999;

        $this->mockConnection->method('getResults')
            ->willReturn([]); 

        $result = $this->gateway->getSceneById($idScene);

        $this->assertNull($result);
    }


    public function testPostSceneInsertsDataAndReturnsId()
    {
        $idSpectacle = 1;
        $sceneData = [
            'name'      => 'Scène d\'ouverture',
            'time'      => 120,
            'fadeIn'    => 5,
            'fadeOut'   => 3,
            'intensity' => 100,
            'date'      => '2026-03-28'
        ];
        $expectedLastId = "42";

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("INSERT INTO Scene"),
                $this->callback(function ($params) use ($idSpectacle, $sceneData) {
                    return $params[':name'] === [$sceneData['name'], PDO::PARAM_STR] &&
                        $params[':time'] === [$sceneData['time'], PDO::PARAM_INT] &&
                        $params[':fadeIn'] === [$sceneData['fadeIn'], PDO::PARAM_INT] &&
                        $params[':fadeOut'] === [$sceneData['fadeOut'], PDO::PARAM_INT] &&
                        $params[':intensity'] === [$sceneData['intensity'], PDO::PARAM_INT] &&
                        $params[':date'] === [$sceneData['date'], PDO::PARAM_STR] &&
                        $params[':idSpectacle'] === [$idSpectacle, PDO::PARAM_INT];
                })
            );

        $this->mockConnection->expects($this->once())
            ->method('lastInsertId')
            ->willReturn($expectedLastId);

        $result = $this->gateway->postScene($idSpectacle, $sceneData);

        $this->assertEquals($expectedLastId, $result);
    }



    public function testPutSceneUpdatesCorrectData()
    {
        $idScene = 123;
        $updatedSceneData = [
            'name'      => 'Scène Finale Modifiée',
            'time'      => 300,
            'fadeIn'    => 10,
            'fadeOut'   => 10,
            'intensity' => 50,
            'date'      => '2026-12-31'
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("UPDATE Scene"), // Plus robuste que de copier toute la chaîne
                $this->callback(function ($params) use ($idScene, $updatedSceneData) {
                    return $params[':name'] === [$updatedSceneData['name'], PDO::PARAM_STR] &&
                        $params[':time'] === [$updatedSceneData['time'], PDO::PARAM_INT] &&
                        $params[':fadeIn'] === [$updatedSceneData['fadeIn'], PDO::PARAM_INT] &&
                        $params[':fadeOut'] === [$updatedSceneData['fadeOut'], PDO::PARAM_INT] &&
                        $params[':intensity'] === [$updatedSceneData['intensity'], PDO::PARAM_INT] &&
                        $params[':date'] === [$updatedSceneData['date'], PDO::PARAM_STR] &&
                        $params[':idScene'] === [$idScene, PDO::PARAM_INT];
                })
            );

        $this->gateway->putScene($idScene, $updatedSceneData);
    }



    public function testDeleteSceneCallsExecutionWithCorrectId()
    {
        $idScene = 88;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Scene WHERE id = :idScene"),
                $this->callback(function ($params) use ($idScene) {
                    return isset($params[':idScene']) && 
                        $params[':idScene'] === [$idScene, PDO::PARAM_INT];
                })
            );

        $this->gateway->deleteScene($idScene);
    }


    public function testGetDetailSceneReturnsFullJoinedData()
    {
        $idScene = 1;
        $mockResults = [
            ['value' => 255, 'id' => 10, 'fName' => 'Spotlight 1']
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->logicalAnd(
                    $this->stringContains("SELECT conf.value"), 
                    $this->stringContains("FROM Configuration conf"),
                    $this->stringContains("order by f.id ASC, c.numChannel ASC") // 'order by' est en minuscule dans ton code
                ),
                [':idScene' => [$idScene, PDO::PARAM_INT]]
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockResults);

        $result = $this->gateway->getDetailScene($idScene);
        
        $this->assertIsArray($result);
        $this->assertEquals(255, $result[0]['value']);
    }



    public function testGetSceneBySequenceIdReturnsOrderedScenes()
    {
        $idSequence = 5;
        
        $mockResults = [
            [
                'sequenceSceneId' => 101, 
                'id' => 10, 
                'name' => 'Scène d\'Intro', 
                'classify' => 1
            ],
            [
                'sequenceSceneId' => 102, 
                'id' => 12, 
                'name' => 'Scène de Transition', 
                'classify' => 2
            ]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->logicalAnd(
                    $this->stringContains("SELECT ss.id as sequenceSceneId", true), // true = ignore la casse
                    $this->stringContains("JOIN Sequence_Scene ss", true),
                    $this->stringContains("ORDER BY ss.classify ASC", true)
                ),
                [':idSequence' => [$idSequence, PDO::PARAM_INT]]
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockResults);

        $result = $this->gateway->getSceneBySequenceId($idSequence);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals(101, $result[0]['sequenceSceneId']);
        $this->assertEquals('Scène d\'Intro', $result[0]['name']);
    }



    public function testPostSceneToSequenceInsertsCorrectIds()
    {
        $idSequence = 10;
        $idScene = 25;
        $place = 1;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("INSERT INTO Sequence_Scene", true), // Ignore la casse
                $this->callback(function ($params) use ($idSequence, $idScene, $place) {
                    return $params[':idSequence'] === [$idSequence, PDO::PARAM_INT] &&
                        $params[':idScene']    === [$idScene, PDO::PARAM_INT] &&
                        $params[':place']        === [$place, PDO::PARAM_INT];
                })
            );

        $this->gateway->postSceneToSequence($idSequence, $idScene, $place);

    }


    public function testDeleteSceneFromSequenceCallsExecutionWithCorrectId()
    {
        $idSceneRelation = 456;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("DELETE FROM Sequence_Scene", true), // 'true' pour ignorer la casse
                $this->callback(function ($params) use ($idSceneRelation) {
                    return isset($params[':idScene']) && 
                        $params[':idScene'] === [$idSceneRelation, PDO::PARAM_INT];
                })
            );

        $this->gateway->deleteSceneFromSequence($idSceneRelation);
    }


    public function testUpdateScenePlaceInSequenceChangesOrderCorrectly()
    {
        $idSceneRelation = 50;
        $newPlace = 3;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->logicalAnd(
                    $this->stringContains("UPDATE Sequence_Scene", true),
                    $this->stringContains("SET classify = :place", true),
                    $this->stringContains("WHERE id = :idScene", true)
                ),
                $this->callback(function ($params) use ($idSceneRelation, $newPlace) {
                    return $params[':place'] === [$newPlace, PDO::PARAM_INT] &&
                        $params[':idScene'] === [$idSceneRelation, PDO::PARAM_INT];
                })
            );

        $this->gateway->updateScenePlaceInSequence($idSceneRelation, $newPlace);
    }


    public function testGetValuesConfigSceneReturnsConfigData()
    {
        $idScene = 7;
        $mockResults = [
            ['address' => 1, 'numChannel' => 1, 'value' => 255, 'isTechnical' => 0]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->logicalAnd(
                    $this->stringContains("SELECT sf.address, c.numChannel", true),
                    $this->stringContains("FROM SpectacleFixture sf", true),
                    $this->stringContains("JOIN Scene_spectacleFixture ssf", true),
                    $this->stringContains("WHERE ssf.idScene = :idScene AND conf.idScene = :idScene", true)
                ),
                [':idScene' => [$idScene, PDO::PARAM_INT]]
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockResults);

        $result = $this->gateway->getValuesConfigScene($idScene);
        
        $this->assertIsArray($result);
        $this->assertEquals(255, $result[0]['value']);
    }
}