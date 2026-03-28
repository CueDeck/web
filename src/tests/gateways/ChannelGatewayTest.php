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
        
        // On crée un mock partiel de ChannelGateway
        // On n'autorise que le mock de 'getLastInsertedId'
        $this->gateway = $this->getMockBuilder(ChannelGateway::class)
            ->setConstructorArgs([$this->connectionMock])
            ->onlyMethods(['getLastInsertedId']) 
            ->getMock();
    }

    public function testGetAllChannelsReturnsArrayOfResults(): void
    {
        // 1. Données de test
        $idMode = 5;
        $expectedResults = [
            ['id' => 1, 'name' => 'Channel 1', 'idMode' => 5],
            ['id' => 2, 'name' => 'Channel 2', 'idMode' => 5]
        ];

        // 2. Configuration du comportement attendu du mock
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("SELECT * FROM Channel where idMode = :idMode"),
                $this->equalTo([':idMode' => [$idMode, PDO::PARAM_INT]])
            );

        $this->connectionMock->expects($this->once())
            ->method('getResults')
            ->willReturn($expectedResults);

        // 3. Exécution de la méthode
        $actualResults = $this->gateway->getAllChannels($idMode);

        // 4. Assertions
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

        // On vérifie l'appel à la base de données via le mock de connexion
        $this->connectionMock->expects($this->once())
            ->method('executeQuery');

        // On mock la méthode interne de la Gateway
        $this->gateway->expects($this->once())
            ->method('getLastInsertedId')
            ->willReturn($expectedId);

        $result = $this->gateway->postChannel($idMode, $channelData);

        $this->assertEquals($expectedId, $result);
    }

    public function testPostChannelUsesDefaultTechnicalValue(): void
    {
        $idMode = 2;
        $channelData = ['type' => 'LED', 'numChannel' => 10]; // isTechnical absent

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->anything(),
                $this->callback(function ($params) {
                    return $params[':isTechnical'][0] === 0; // Vérifie la valeur par défaut
                })
            );

        $this->gateway->method('getLastInsertedId')->willReturn("16");

        $this->gateway->postChannel($idMode, $channelData);
    }


    public function testPostConfigInsertsWithCorrectConstants(): void
    {
        // 1. Données de test
        $idScene = 123;
        $channel = ['id' => 456];

        // 2. Configuration du mock de connexion
        // On s'attend à ce que executeQuery soit appelé une fois
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO Configuration VALUES (:idScene, :idChannel, 0)"),
                $this->equalTo([
                    ':idScene'   => [123, PDO::PARAM_INT],
                    ':idChannel' => [456, PDO::PARAM_INT]
                ])
            );

        // 3. Appel de la méthode
        $this->gateway->postConfig($idScene, $channel);
        
        // Pas besoin d'assertion de retour puisque la méthode est 'void'
        // Le test passera si 'executeQuery' reçoit les bons arguments.
    }


    public function testDeleteConfigBySpectacleFixtureCallsExecuteWithCorrectParams(): void
    {
        // 1. Données de test
        $idScene = 10;
        $idSpectacleFixture = 55;

        // 2. Définition de la requête attendue
        // Attention : la chaîne doit être identique (espaces, retours à la ligne) 
        // ou vous pouvez utiliser stringContains pour plus de souplesse.
        $expectedQuery = "DELETE FROM Configuration
                    WHERE idScene = :idScene AND idChannel IN (
                        SELECT c.id FROM Channel c
                        JOIN Mode m ON c.idMode = m.id
                        JOIN SpectacleFixture sf ON m.id = sf.idMode
                        WHERE sf.id = :idSpectacleFixture
                    )";

        // 3. Configuration du mock
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->callback(function($query) {
                    // On vérifie que la requête contient les mots clés essentiels 
                    // pour éviter que le test échoue à cause d'un simple espace
                    return str_contains($query, 'DELETE FROM Configuration') && 
                        str_contains($query, 'sf.id = :idSpectacleFixture');
                }),
                $this->equalTo([
                    ':idScene' => [$idScene, PDO::PARAM_INT],
                    ':idSpectacleFixture' => [$idSpectacleFixture, PDO::PARAM_INT]
                ])
            );

        // 4. Exécution
        $this->gateway->deleteConfigBySpectacleFixture($idScene, $idSpectacleFixture);
    }

    public function testPutChannelUpdatesCorrectRow(): void
    {
        // 1. Données de test
        $idChannel = 88;
        $channelData = [
            'type' => 'Laser',
            'isTechnical' => 0,
            'numChannel' => 5
        ];

        // 2. Configuration du mock
        // On vérifie que la requête UPDATE contient les bons paramètres et la clause WHERE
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
                    ':idChannel'   => [88, PDO::PARAM_INT] // self::ID_CHANNEL résolu
                ])
            );

        // 3. Appel de la méthode
        $this->gateway->putChannel($idChannel, $channelData);
    }

    public function testDeleteChannelCallsExecuteWithCorrectId(): void
    {
        // 1. Données de test
        $idChannel = 99;

        // 2. Configuration du mock de connexion
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("DELETE FROM Channel WHERE id = :idChannel"),
                $this->equalTo([
                    ':idChannel' => [99, PDO::PARAM_INT] // self::ID_CHANNEL vaut ':idChannel'
                ])
            );

        // 3. Appel de la méthode
        $this->gateway->deleteChannel($idChannel);
    }

    public function testUpdateConfigCorrectlyBindsAllParameters(): void
    {
        // 1. Données de test
        $idScene = 10;
        $idChannel = 20;
        $value = 255;

        // 2. Configuration du mock
        // On s'attend à ce que executeQuery reçoive la requête UPDATE 
        // et le tableau associant les constantes aux valeurs typées.
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("UPDATE Configuration SET value = :value WHERE idScene = :idScene AND idChannel = :idChannel"),
                $this->equalTo([
                    ':value'     => [255, PDO::PARAM_INT], // self::VALUE
                    ':idScene'   => [10, PDO::PARAM_INT],  // self::ID_SCENE
                    ':idChannel' => [20, PDO::PARAM_INT]   // self::ID_CHANNEL
                ])
            );

        // 3. Appel de la méthode
        $this->gateway->updateConfig($idScene, $idChannel, $value);
    }


    public function testGetSpectacleFixtureConfigReturnsData(): void
    {
        // 1. Données de test
        $idSpectacleFixture = 7;
        $mockedDbRows = [
            ['id' => 101, 'type' => 'Dimmer', 'value' => 255],
            ['id' => 102, 'type' => 'Pan', 'value' => 128]
        ];

        // 2. Configuration du mock
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT c.*, sfc.value FROM Channel c"),
                $this->equalTo([
                    ':idSpectacleFixture' => [7, PDO::PARAM_INT] // self::ID_SPECTACLE_FIXTURE
                ])
            );

        // On simule le retour des lignes de la base de données
        $this->connectionMock->expects($this->once())
            ->method('getResults')
            ->willReturn($mockedDbRows);

        // 3. Appel de la méthode
        $results = $this->gateway->getSpectacleFixtureConfig($idSpectacleFixture);

        // 4. Assertions
        $this->assertIsArray($results);
        $this->assertCount(2, $results);
        $this->assertEquals($mockedDbRows, $results);
    }


    public function testPostConfigSpectacleFixtureInsertsWithCorrectParams(): void
    {
        // 1. Données de test
        $idSpectacleFixture = 101;
        $idChannel = 202;
        $value = 127;

        // 2. Configuration du mock
        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO SpectacleFixtureConfiguration VALUES (:idSpectacleFixture, :idChannel, :value)"),
                $this->equalTo([
                    ':idSpectacleFixture' => [101, PDO::PARAM_INT],
                    ':idChannel'          => [202, PDO::PARAM_INT],
                    ':value'              => [127, PDO::PARAM_INT] // Correction ici : ':value' au lieu de ':idValue'
                ])
            );

        // 3. Appel de la méthode
        $this->gateway->postConfigSpectacleFixture($idSpectacleFixture, $idChannel, $value);
    }



    public function testUpdateConfigSpectacleFixtureUpdatesCorrectValue(): void
    {
        // 1. Données de test
        $idSpectacleFixture = 50;
        $idChannel = 5;
        $newValue = 200;

        // 2. Configuration du mock
        // On vérifie que la requête cible la bonne table et les bonnes conditions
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

        // 3. Appel de la méthode
        $this->gateway->updateConfigSpectacleFixture($idSpectacleFixture, $idChannel, $newValue);
    }
}