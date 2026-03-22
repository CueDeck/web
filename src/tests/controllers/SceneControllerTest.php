<?php

use PHPUnit\Framework\TestCase;
use controllers\SceneController;
use services\IService;
use entities\ChannelType;

class SceneControllerTest extends TestCase
{
    public function testConstructeurInitialiseService()
    {
        $controller = new SceneController();

        $this->assertInstanceOf(SceneController::class, $controller);
    }

    public function testShowPaginatedSceneWithInvalidId()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 'abc', // invalide
            'page' => 1
        ];

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError']);
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->showPaginatedScene($params);
    }


}
