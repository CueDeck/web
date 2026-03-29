<?php

namespace managers;

use PHPUnit\Framework\TestCase;
use services\ServiceApi;

class ProcessManagerRunFixtureTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRunFixtureSendsDataToSocket()
    {
        $pm = new ProcessManager();

        // 1. Mock du Service
        $configs = [['address' => 1, 'numChannel' => 1, 'value' => 255]];
        $serviceMock = $this->createMock(ServiceApi::class);
        $serviceMock->method('getValuesConfigSpectacleFixture')->willReturn($configs);

        // 2. Préparation de la Socket simulée
        $socket = fopen('php://temp', 'r+');

        // 3. Injection des dépendances privées (service et wsSocket)
        $reflection = new \ReflectionClass(ProcessManager::class);
        
        $propService = $reflection->getProperty('service');
        $propService->setAccessible(true);
        $propService->setValue($pm, $serviceMock);

        $propSocket = $reflection->getProperty('wsSocket');
        $propSocket->setAccessible(true);
        $propSocket->setValue($pm, $socket);

        // 4. Exécution
        $pm->runFixture(1, "localhost");

        // 5. Vérification de ce qui a été écrit dans la socket
        rewind($socket);
        $writtenContent = stream_get_contents($socket);

        $this->assertNotEmpty($writtenContent, "La méthode aurait dû écrire des données dans la socket.");
        
        // Si ta méthode envoie du binaire Art-Net, on peut vérifier la présence 
        // de l'en-tête "Art-Net" dans le flux websocket (si non masqué)
        // $this->assertStringContainsString('Art-Net', $writtenContent);
    }
}