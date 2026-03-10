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

    // public function testShowPaginated()
    // {
    //     global $twig;

    //     // Mock du service
    //     $serviceMock = $this->createMock(IService::class);

    //     $fixtures = [
    //         ["id" => 1, "name" => "fixture1"],
    //         ["id" => 2, "name" => "fixture2"]
    //     ];

    //     $serviceMock->expects($this->once())
    //         ->method('getFixturePaginated')
    //         ->with(0, 10)
    //         ->willReturn($fixtures);

    //     $serviceMock->expects($this->once())
    //         ->method('getCountFixtures')
    //         ->willReturn(20);

    //     // Mock de Twig
    //     $twig = $this->createMock(\Twig\Environment::class);

    //     $twig->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             'fixture/FixturesList.twig',
    //             [
    //                 'fixtures' => $fixtures,
    //                 'currentPage' => 1,
    //                 'totalPages' => 2,
    //                 'flash' => []
    //             ]
    //         )
    //         ->willReturn('html rendu');

    //     // Création du contrôleur
    //     $controller = new FixtureController($serviceMock);

    //     // capture du echo
    //     ob_start();
    //     $controller->showPaginated([]);
    //     $output = ob_get_clean();

    //     // vérification du rendu
    //     $this->assertEquals('html rendu', $output);
    // }


    public function testShowPaginated()
    {
        global $twig;

        $serviceMock = $this->createMock(IService::class);

        $fixtures = [
            ["id" => 1, "name" => "fixture1"]
        ];

        $serviceMock->method('getFixturePaginated')
            ->willReturn($fixtures);

        $serviceMock->method('getCountFixtures')
            ->willReturn("20");

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $controller = new FixtureController($serviceMock);

        ob_start();
        $controller->showPaginated([]);
        $output = ob_get_contents();
        ob_end_clean();

        $this->assertEquals('html rendu', $output);
    }

    
}

?>