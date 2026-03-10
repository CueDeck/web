<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\IService;

class FixtureControllerTest extends TestCase
{
    public function testConstructeurInitialiseService()
    {
        $controller = new FixtureController();

        $this->assertInstanceOf(FixtureController::class, $controller);
    }

    // Test de la méthode showPaginated avec aucune fixture
    public function testShowPaginated()
    {
        global $twig;

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('getFixturePaginated')
            ->willReturn([]);

        $serviceMock->method('getCountFixtures')
            ->willReturn(20);


        $controller = new FixtureController();

        // Remplacement de la propriété privée $service
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        // Mock de Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        // appel de la fonction
        $controller->showPaginated([]);
    }

    // //Test de la méthode showPaginated avec des fixtures
    // public function testShowPaginatedWithFixtures(){
    //     global $twig;

    //     // Mock du service
    //     $serviceMock = $this->createMock(IService::class);

    //     $fixtures = [
    //         ['id' => 1, 'name' => 'Fixture 1'],
    //         ['id' => 2, 'name' => 'Fixture 2'],
    //     ];

    //     $serviceMock->method('getFixturePaginated')
    //         ->willReturn($fixtures);

    //     $serviceMock->method('getCountFixtures')
    //         ->willReturn(20);
        
    //     $controller = new FixtureController();

    //     // Remplacement de la propriété privée $service
    //     $reflection = new ReflectionClass($controller);
    //     $property = $reflection->getProperty('service');
    //     $property->setAccessible(true);
    //     $property->setValue($controller, $serviceMock);
    //     // Mock de Twig
    //     $twig = $this->createMock(\Twig\Environment::class);
    //     $twig->method('render')
    //         ->willReturn('html rendu');
    //     $this->expectOutputString('html rendu');
    //     // appel de la fonction
    //     $controller->showPaginated([]);
    // }

    
}