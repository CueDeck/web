<?php

use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\SequenceGateway;

class SequenceGatewayTest extends TestCase
{
    private $mockConnection;
    private $gateway;

    protected function setUp(): void
    {
        $this->mockConnection = $this->createMock(Connection::class);
        
        $this->gateway = new SequenceGateway($this->mockConnection);
    }

    public function testGetPaginatedSendsCorrectQueryAndParameters()
    {
        $idSpectacle = 12;
        $offset = 0;
        $limit = 10;
        $expectedResults = [
            ['id' => 1, 'place' => 1, 'ssId' => 101],
            ['id' => 2, 'place' => 2, 'ssId' => 102]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'SELECT s.*, ss.place') && 
                           str_contains($query, 'WHERE ss.idSpectacle = :idSpectacle');
                }),
                $this->equalTo([
                    ':offset' => [$offset, PDO::PARAM_INT],
                    ':limit' => [$limit, PDO::PARAM_INT],
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT],
                ])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        $result = $this->gateway->getPaginated($idSpectacle, $offset, $limit);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals($expectedResults, $result);
    }




    public function testGetCountReturnsCorrectInteger()
    {
        $idSpectacle = 42;
        $dbResult = [
            ['count' => '15']
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('SELECT COUNT(*)'),
                $this->equalTo([':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($dbResult);

        $count = $this->gateway->getCount($idSpectacle);

        $this->assertIsInt($count, "La méthode doit retourner un entier.");
        $this->assertEquals(15, $count, "Le nombre de séquences doit correspondre au résultat de la requête.");
    }




    public function testGetSequenceByIdReturnsDataWhenFound()
    {
        $idSequence = 5;
        $fakeData = [
            ['id' => 5, 'nom' => 'Introduction', 'duree' => 120]
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('WHERE id = :idSequence'),
                $this->equalTo([':idSequence' => [$idSequence, PDO::PARAM_INT]])
            );

        $this->mockConnection->method('getResults')->willReturn($fakeData);

        $result = $this->gateway->getSequenceById($idSequence);

        $this->assertIsArray($result);
        $this->assertEquals(5, $result['id']);
    }

    public function testGetSequenceByIdReturnsNullWhenNotFound()
    {
        $idSequence = 999;

        $this->mockConnection->method('getResults')->willReturn([]);

        $result = $this->gateway->getSequenceById($idSequence);

        $this->assertNull($result);
    }




    public function testPutSequenceExecutesUpdateWithCorrectParameters()
    {
        $idSequence = 8;
        $sequenceData = [
            'name' => 'Nouvelle Scène',
            'dateLastModif' => '2023-10-27 14:30:00'
        ];

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'UPDATE Sequence SET') && 
                        str_contains($query, 'WHERE id = :idSequence');
                }),
                $this->equalTo([
                    ':name' => [$sequenceData['name'], PDO::PARAM_STR],
                    ':dateLastModif' => [$sequenceData['dateLastModif'], PDO::PARAM_STR],
                    ':idSequence' => [$idSequence, PDO::PARAM_INT],
                ])
            );

        $this->gateway->putSequence($idSequence, $sequenceData);
    }




    public function testDeleteSequenceExecutesCorrectQuery()
    {
        $idSequence = 99;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'DELETE FROM Sequence') && 
                        str_contains($query, 'WHERE id = :idSequence');
                }),
                $this->equalTo([
                    ':idSequence' => [$idSequence, PDO::PARAM_INT]
                ])
            );

        $this->gateway->deleteSequence($idSequence);
        
    }




    public function testPostSpectacleSequenceInsertsCorrectValues()
    {
        $idSpectacle = 10;
        $idSequence = 50;
        $place = 1;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'INSERT INTO Sequence_spectacle') && 
                        str_contains($query, 'VALUES (null, :place, :idSequence, :idSpectacle)');
                }),
                $this->equalTo([
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT],
                    ':idSequence' => [$idSequence, PDO::PARAM_INT],
                    ':place' => [$place, PDO::PARAM_INT],
                ])
            );

        $this->gateway->postSpectacleSequence($idSpectacle, $idSequence, $place);
    }



    public function testUpdateSequencePlaceInSpectacleExecutesCorrectly()
    {
        $idSequence = 150;
        $newPlace = 3;

        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    return str_contains($query, 'UPDATE Sequence_spectacle') && 
                        str_contains($query, 'SET place = :place') &&
                        str_contains($query, 'WHERE id = :idSequence');
                }),
                $this->equalTo([
                    ':place' => [$newPlace, PDO::PARAM_INT],
                    ':idSequence' => [$idSequence, PDO::PARAM_INT],
                ])
            );

        $this->gateway->updateSequencePlaceInSpectacle($idSequence, $newPlace);
    }
}