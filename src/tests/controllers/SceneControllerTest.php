<?php

use PHPUnit\Framework\TestCase;
use controllers\SceneController;
use services\IService;
use entities\ChannelType;
use utils\ProcessManager;
use org\bovigo\vfs\vfsStream;
use Twig\Environment;
use services\ServiceApi;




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
            'idSpectacle' => 'abc',
            'page' => 1
        ];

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

    public function testShowPaginatedSceneValid()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'page' => 2
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(5, 10, 10)
            ->willReturn(['scene1', 'scene2']);

        $serviceMock->expects($this->once())
            ->method('getCountScenes')
            ->with(5)
            ->willReturn(20);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneList.twig',
                $this->callback(function ($data) {
                    return $data['idSpectacle'] == 5
                        && $data['currentPage'] == 2
                        && $data['totalPages'] == 2
                        && isset($data['scenes']);
                })
            )
            ->willReturn('html ok');

        $this->expectOutputString('html ok');

        $controller->showPaginatedScene($params);
    }




    


    public function testAddSceneFormValidId()
    {
        $controller = new SceneController();

        // Mock Twig
        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddForm.twig',
                $this->callback(function ($data) {
                    return isset($data['idSpectacle']) && $data['idSpectacle'] === 5;
                })
            )
            ->willReturn('HTML_VALID');

        // Injecter le mock dans le global
        $GLOBALS['twig'] = $twigMock;

        $this->expectOutputString('HTML_VALID');

        $controller->addSceneForm(['idSpectacle' => 5]);
    }





    /**
     * @runInSeparateProcess
     */
    public function testAddSceneInvalidInputs()
    {
        $controller = new SceneController();

        // 🔹 Récupérer la constante privée INVALID_ID_SPECTACLE
        $ref = new ReflectionClass($controller);
        $invalidIdMsg = $ref->getConstant('INVALID_ID_SPECTACLE');

        // 🔹 Mock Twig
        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddForm.twig',
                $this->callback(function ($data) use ($invalidIdMsg) {
                    return isset($data['dVueError']) 
                        && in_array($invalidIdMsg, $data['dVueError'])
                        && $data['idSpectacle'] === 'invalid';
                })
            )
            ->willReturn('HTML_INVALID');

        $GLOBALS['twig'] = $twigMock;

        $_POST = [
            'name' => '', // invalide
            'time' => 123, // invalide
            'fadeIn' => 'abc', // invalide
            'fadeOut' => 'xyz', // invalide
            'intensity' => 'none', // invalide
        ];

        $this->expectOutputString('HTML_INVALID');

        $controller->addScene(['idSpectacle' => 'invalid']);
    }



    public function testDeleteSceneInvalidId()
    {
        global $twig;

        $controller = new SceneController();

        // Mock Twig
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneList.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'][0])
                        && isset($data['dVueError'][1])
                        && $data['idSpectacle'] === 'invalid';
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->deleteScene([
            'idSpectacle' => 'invalid',
            'idScene' => 'invalid'
        ]);
    }



    

    public function testShowDetailSceneInvalidIds()
    {
        global $twig;

        $controller = new \controllers\SceneController();

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        // Récupérer la constante privée SPECTACLE_LIST_VIEW
        $ref = new \ReflectionClass($controller);
        $const = $ref->getReflectionConstant('SPECTACLE_LIST_VIEW');
        $constValue = $const->getValue();

        $twig->expects($this->once())
            ->method('render')
            ->with(
                $constValue,
                $this->callback(fn($data) => isset($data['dVueError']))
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->showDetailScene(['idSpectacle' => 'invalid', 'idScene' => 'invalid']);
    }


    public function testShowDetailSceneValid()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getDetailScene')
            ->with(10)
            ->willReturn([
                'name' => 'Scene test'
            ]);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneDetail.twig',
                $this->callback(function ($data) {
                    return $data['idSpectacle'] === 5
                        && $data['idScene'] === 10
                        && isset($data['detailScene']);
                })
            )
            ->willReturn('html detail');

        $this->expectOutputString('html detail');

        $controller->showDetailScene($params);
    }






    public function testAddFixtureFormWithErrors()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 'abc',
            'idScene' => 'xyz'
        ];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('getFixtureNotInScene');

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                $controller->getSPECTACLE_LIST_VIEW(),
                $this->callback(function ($data) {
                    return isset($data['dVueError']) && count($data['dVueError']) >= 1;
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->addFixtureForm($params);
    }


    public function testAddFixtureFormValid()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixtureNotInScene')
            ->with(10, 5)
            ->willReturn(['fixture1', 'fixture2']);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddFixtureForm.twig',
                [
                    'fixtures' => ['fixture1', 'fixture2'],
                    'idSpectacle' => 5,
                    'idScene' => 10,
                ]
            )
            ->willReturn('html ok');

        $this->expectOutputString('html ok');

        $controller->addFixtureForm($params);
    }






    public function testAddFixtureWithErrors()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 'abc',
            'idScene' => 'xyz'
        ];

        $_POST = [
            'idFixture' => 'bad-format'
        ];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('postFixtureToScene');

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddFixtureForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError']) && count($data['dVueError']) >= 1;
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->addFixture($params);
    }


   





    public function testSaveConfigWithErrors()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 'abc',
            'idScene' => 'xyz'
        ];

        $_POST = [
            'config' => []
        ];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('updateConfig');

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneDetail.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && count($data['dVueError']) >= 1
                        && isset($data['idSpectacle'])
                        && isset($data['idScene']);
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->saveConfig($params);
    }


    public function testSaveConfigErrorInvalidIds()
    {
        global $twig;

        $controller = new \controllers\SceneController();

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        // On récupère les constantes privées via Reflection
        $ref = new \ReflectionClass(\controllers\SceneController::class);
        $invalidIdSpectacle = $ref->getConstant('INVALID_ID_SPECTACLE');
        $invalidIdScene = $ref->getConstant('INVALID_ID_SCENE');

        // On attend que render soit appelé avec les bons paramètres
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneDetail.twig',
                $this->callback(function ($data) use ($invalidIdSpectacle, $invalidIdScene) {
                    return isset($data['dVueError'])
                        && in_array($invalidIdSpectacle, $data['dVueError'])
                        && in_array($invalidIdScene, $data['dVueError']);
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        // On passe des ids invalides
        $_POST['config'] = ['some' => 'value'];
        $controller->saveConfig([
            'idSpectacle' => 'invalid',
            'idScene' => 'invalid'
        ]);
    }

    public function testSaveConfigErrorEmptyConfig()
    {
        global $twig;
        $_POST['config'] = [];
        $_SESSION = [];

        $params = ['idSpectacle' => 5, 'idScene' => 10];

        $controller = new \controllers\SceneController();

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneDetail.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && in_array('Aucune donnée valide reçue.', $data['dVueError']);
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->saveConfig($params);
    }



    public function testUpdateSceneForm()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getSceneById')
            ->with(10)
            ->willReturn([
                'name' => 'Scene test',
                'time' => '10:00'
            ]);

        $reflection = new ReflectionClass(SceneController::class);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneUpdateForm.twig',
                [
                    'idScene' => 10,
                    'idSpectacle' => 5,
                    'oldScene' => [
                        'name' => 'Scene test',
                        'time' => '10:00'
                    ],
                ]
            )
            ->willReturn('html form');

        $this->expectOutputString('html form');

        $controller->updateSceneForm($params);
    }









    public function testShowLog()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneLog.twig',
                [
                    'idSpectacle' => 5,
                    'idScene' => 10,
                ]
            )
            ->willReturn('html log');

        $this->expectOutputString('html log');

        $controller->showLog($params);
    }






    public function testLogCallsShowLog()
    {
        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['showLog'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showLog')
            ->with($params);

        $controller->log($params);
    }






    public function testLogContentCallsGetLogContent()
    {
        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['getLogContent'])
            ->getMock();

        $controller->expects($this->once())
            ->method('getLogContent')
            ->with($params);

        $controller->logContent($params);
    }

}
