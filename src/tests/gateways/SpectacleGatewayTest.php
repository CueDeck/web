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
        // On simule la classe Connection
        $this->mockConnection = $this->createMock(Connection::class);
        $this->gateway = new SpectacleGateway($this->mockConnection);
    }

    public function testGetAllSpectaclesSendsCorrectQueryAndParameters()
    {
        // 1. Données de test
        $idUser = 42;
        $index = 10;
        $count = 5;
        $expectedResults = [
            ['id' => 1, 'nom' => 'Le Roi Lion'],
            ['id' => 2, 'nom' => 'Mamma Mia']
        ];

        // 2. Configuration du Mock
        // On vérifie que executeQuery est appelé une fois avec les bons arguments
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

        // On simule le retour de getResults
        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        // 3. Exécution
        $actualResults = $this->gateway->getAllSpectacles($idUser, $index, $count);

        // 4. Assertions
        $this->assertEquals($expectedResults, $actualResults);
    }



    public function testGetCountReturnsInteger()
    {
        // 1. Données de test
        $idUser = 7;
        $mockDbResult = [
            ['count' => '12'] // La DB renvoie souvent des strings pour les agrégats
        ];
        $expectedInt = 12;

        // 2. Configuration du Mock pour la requête
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('SELECT COUNT(*)'),
                $this->equalTo([':idUser' => [$idUser, PDO::PARAM_INT]])
            );

        // Simulation du retour de getResults
        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockDbResult);

        // 3. Exécution
        $result = $this->gateway->getCount($idUser);

        // 4. Assertions
        $this->assertIsInt($result, "La méthode doit retourner un entier.");
        $this->assertEquals($expectedInt, $result);
    }



    public function testGetSpectacleByIdReturnsDataWhenFound()
    {
        // 1. Données de test
        $idSpectacle = 101;
        $mockData = [
            ['id' => 101, 'nom' => 'Casse-Noisette', 'lieu' => 'Opéra']
        ];

        // 2. Mocking
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('WHERE id = :idSpectacle'),
                $this->equalTo([':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]])
            );

        $this->mockConnection->expects($this->once())
            ->method('getResults')
            ->willReturn($mockData);

        // 3. Exécution
        $result = $this->gateway->getSpectacleById($idSpectacle);

        // 4. Assertions
        $this->assertCount(1, $result);
        $this->assertEquals('Casse-Noisette', $result[0]['nom']);
    }

    public function testGetSpectacleByIdReturnsEmptyArrayWhenNotFound()
    {
        // 1. Simulation d'un ID inexistant
        $idSpectacle = 999;
        
        $this->mockConnection->method('getResults')
            ->willReturn([]); // On simule aucun résultat trouvé

        // 2. Exécution
        $result = $this->gateway->getSpectacleById($idSpectacle);

        // 3. Assertion
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }




    public function testPostSpectacleReturnsLastInsertedIdOnSuccess()
    {
        // 1. Données de test
        $spectacleName = "Le Lac des Cygnes";
        $expectedId = "45"; // PDO::lastInsertId() retourne souvent une string

        // 2. Configuration du Mock pour la requête d'insertion
        // On s'assure que executeQuery reçoit le bon nom avec le bon type PDO
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('INSERT INTO Spectacle'),
                $this->equalTo([':name' => [$spectacleName, PDO::PARAM_STR]])
            );

        // On simule la méthode qui récupère le dernier ID inséré
        // (Note : Assure-toi que getLastInsertedId() appelle bien une méthode du mock)
        $this->mockConnection->expects($this->once())
            ->method('lastInsertId') 
            ->willReturn($expectedId);

        // 3. Exécution
        $result = $this->gateway->postSpectacle($spectacleName);

        // 4. Assertions
        $this->assertEquals($expectedId, $result);
    }



    public function testPostUserSpectacleSendsCorrectParameters()
    {
        // 1. Données de test
        $idUser = 123;
        $idSpectacle = 456;

        // 2. Configuration du Mock
        // On s'attend à ce que executeQuery soit appelée exactement une fois
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    // On vérifie que la requête contient les bons éléments SQL
                    return str_contains($query, 'INSERT INTO UserSpectacle') &&
                        str_contains($query, ':idUser') &&
                        str_contains($query, ':idSpectacle');
                }),
                $this->equalTo([
                    ':idUser' => [$idUser, PDO::PARAM_INT],
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        // 3. Exécution
        // Puisque la méthode retourne void, on l'appelle simplement.
        // Si executeQuery n'est pas appelée comme prévu, PHPUnit lèvera une exception.
        $this->gateway->postUserSpectacle($idUser, $idSpectacle);
    }



    public function testDeleteSpectacleSendsCorrectQuery()
    {
        // 1. Données de test
        $idSpectacle = 88;

        // 2. Configuration du Mock
        // On s'attend à ce que executeQuery soit appelée une seule fois
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Spectacle WHERE id = :idSpectacle"),
                $this->equalTo([
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        // 3. Exécution
        $this->gateway->deleteSpectacle($idSpectacle);
        
        // Le test réussit si aucune exception n'est levée et que les attentes du mock sont remplies.
    }



    public function testPutSpectacleUpdatesCorrectly()
    {
        // 1. Données de test
        $idSpectacle = 25;
        $newName = "Le Fantôme de l'Opéra";

        // 2. Configuration du Mock
        $this->mockConnection->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains('UPDATE Spectacle SET name = :name WHERE id = :idSpectacle'),
                $this->equalTo([
                    ':name' => [$newName, PDO::PARAM_STR],
                    ':idSpectacle' => [$idSpectacle, PDO::PARAM_INT]
                ])
            );

        // 3. Exécution
        $this->gateway->putSpectacle($idSpectacle, $newName);
        
        // Succès si executeQuery est appelé avec ces paramètres précis.
    }
}