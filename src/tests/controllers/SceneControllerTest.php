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

        $controller = new FixtureController();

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

    public function testShowPaginatedSceneValid()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 5,
            'page' => 2
        ];

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(5, 10, 10) // offset = (2-1)*10
            ->willReturn(['scene1', 'scene2']);

        $serviceMock->expects($this->once())
            ->method('getCountScenes')
            ->with(5)
            ->willReturn(20);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneList.twig',
                $this->callback(function ($data) {
                    return $data['idSpectacle'] === 5
                        && $data['currentPage'] === 2
                        && $data['totalPages'] === 2
                        && isset($data['scenes']);
                })
            )
            ->willReturn('html ok');

        $this->expectOutputString('html ok');

        $controller->showPaginatedScene($params);
    }




    public function testAddSceneFormWithInvalidId()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc' // invalide
        ];

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                FixtureController::SPECTACLE_LIST_VIEW,
                $this->callback(function ($data) {
                    return isset($data['dVueError']);
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->addSceneForm($params);
    }


    public function testAddSceneFormValid()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 10
        ];

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddForm.twig',
                [
                    'idSpectacle' => 10
                ]
            )
            ->willReturn('html form');

        $this->expectOutputString('html form');

        $controller->addSceneForm($params);
    }





    public function testAddSceneWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc' // invalide
        ];

        $_POST = [
            'name' => 123,
            'time' => 456,
            'fadeIn' => 'bad',
            'fadeOut' => 'bad',
            'intensity' => 'bad'
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())->method('postScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && count($data['dVueError']) >= 1;
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->addScene($params);
    }


    public function testAddSceneValid()
    {
        global $twig;

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginatedScene'])
            ->getMock();

        $params = [
            'idSpectacle' => 5
        ];

        $_POST = [
            'name' => 'Scene 1',
            'time' => '10:00',
            'fadeIn' => 1,
            'fadeOut' => 2,
            'intensity' => 100
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('postScene')
            ->with(
                5,
                $this->callback(function ($data) {
                    return $data['name'] === 'Scene 1'
                        && $data['time'] === '10:00'
                        && $data['fadeIn'] === 1
                        && $data['fadeOut'] === 2
                        && $data['intensity'] === 100
                        && isset($data['date']); // date dynamique
                })
            );

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock showPaginatedScene
        $controller->expects($this->once())
            ->method('showPaginatedScene')
            ->with([
                'idSpectacle' => 5,
                'page' => 1
            ]);

        // Twig inutile ici mais on le mock pour éviter erreurs global
        $twig = $this->createMock(\Twig\Environment::class);

        $controller->addScene($params);
    }



    public function testDeleteSceneWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc', // invalide
            'idScene' => 'xyz'      // invalide
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())->method('deleteScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneList.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && count($data['dVueError']) >= 1
                        && isset($data['idSpectacle']);
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->deleteScene($params);
    }


    public function testDeleteSceneValid()
    {
        global $twig;

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginatedScene'])
            ->getMock();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('deleteScene')
            ->with(10);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock redirection
        $controller->expects($this->once())
            ->method('showPaginatedScene')
            ->with([
                'idSpectacle' => 5,
                'page' => 1
            ]);

        // Twig inutile ici mais nécessaire (global)
        $twig = $this->createMock(\Twig\Environment::class);

        $controller->deleteScene($params);
    }




    public function testShowDetailSceneWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc', // invalide
            'idScene' => 'xyz'      // invalide
        ];

        // Mock service (ne doit jamais être appelé)
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())->method('getDetailScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                FixtureController::SPECTACLE_LIST_VIEW,
                $this->callback(function ($data) {
                    return isset($data['dVueError']) && count($data['dVueError']) >= 1;
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->showDetailScene($params);
    }


    public function testShowDetailSceneValid()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getDetailScene')
            ->with(10)
            ->willReturn([
                'name' => 'Scene test'
            ]);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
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

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc', // invalide
            'idScene' => 'xyz'      // invalide
        ];

        // Mock service → ne doit jamais être appelé
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('getFixtureNotInScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                FixtureController::SPECTACLE_LIST_VIEW,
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

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixtureNotInScene')
            ->with(10, 5)
            ->willReturn(['fixture1', 'fixture2']);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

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






    public function testAddFixtureToSceneWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc',
            'idScene' => 'xyz'
        ];

        $_POST = [
            'idFixture' => 'bad-format'
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('postFixtureToScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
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


    public function testAddFixtureToSceneValid()
    {
        global $twig;

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showDetailScene'])
            ->getMock();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $_POST = [
            'idFixture' => '3-2' // idFixture=3, idMode=2
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('postFixtureToScene')
            ->with(10, 3, 2);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock redirection
        $controller->expects($this->once())
            ->method('showDetailScene')
            ->with([
                'idSpectacle' => 5,
                'idScene' => 10
            ]);

        $twig = $this->createMock(\Twig\Environment::class);

        $controller->addFixture($params);
    }






    public function testSaveConfigWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 'abc',
            'idScene' => 'xyz'
        ];

        $_POST = [
            'config' => [] // vide → erreur
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('updateConfig');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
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


    public function testSaveConfigValid()
    {
        global $twig;

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showDetailScene'])
            ->getMock();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        $_POST = [
            'config' => [
                ['fixture' => 1, 'value' => 255],
                ['fixture' => 2, 'value' => 128]
            ]
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('updateConfig')
            ->with(10, $_POST['config']);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock redirection
        $controller->expects($this->once())
            ->method('showDetailScene')
            ->with([
                'idSpectacle' => 5,
                'idScene' => 10
            ]);

        $twig = $this->createMock(\Twig\Environment::class);

        $controller->saveConfig($params);
    }






    public function testUpdateSceneForm()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getSceneById')
            ->with(10)
            ->willReturn([
                'name' => 'Scene test',
                'time' => '10:00'
            ]);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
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






    public function testUpdateSceneWithErrors()
    {
        global $twig;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['showPaginatedScene'])
            ->getMock();

        $_POST = [
            'name' => null, // invalide
            'time' => '10:00',
            'fadeIn' => 1,
            'fadeOut' => 1,
            'intensity' => 50
        ];

        $params = [
            'idSpectacle' => 1,
            'idScene' => 2
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('updateScene');

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneUpdateForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError']);
                })
            )
            ->willReturn('error');

        $this->expectOutputString('error');

        $controller->updateScene($params);
    }


    public function testUpdateSceneSuccess()
    {
        global $twig;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['showPaginatedScene'])
            ->getMock();

        $_POST = [
            'name' => 'Scene 1',
            'time' => '10:00',
            'fadeIn' => 1,
            'fadeOut' => 2,
            'intensity' => 80
        ];

        $params = [
            'idSpectacle' => 1,
            'idScene' => 2
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('updateScene')
            ->with(
                2,
                $this->callback(function ($data) {
                    return $data['name'] === 'Scene 1'
                        && $data['time'] === '10:00'
                        && $data['fadeIn'] === 1
                        && $data['fadeOut'] === 2
                        && $data['intensity'] === 80
                        && isset($data['date']);
                })
            );

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // showPaginatedScene doit être appelé
        $controller->expects($this->once())
            ->method('showPaginatedScene')
            ->with(['idSpectacle' => 1]);

        // Twig ne doit PAS être appelé
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->never())->method('render');

        $controller->updateScene($params);
    }







    public function testRunSceneConflictWithoutForce()
    {
        global $_POST;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['header'])
            ->getMock();

        $_POST['force'] = 'false';
        $params = ['idScene' => 10];

        // Création d’un faux dossier pour thread.pid
        $root = vfsStream::setup('root');
        $pidFile = vfsStream::newFile('thread.pid')->at($root)->setContent('12345');

        // Mock ProcessManager → ne doit jamais être appelé
        $processManagerMock = $this->createMock(ProcessManager::class);
        $processManagerMock->expects($this->never())
            ->method('luch');

        // Redéfinir le chemin dans le controller (ou setter)
        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('pidFile');
        $prop->setAccessible(true);
        $prop->setValue($controller, $pidFile->url());

        // Capture JSON
        $this->expectOutputString(json_encode(['status'=>'conflict']));

        // On exécute la fonction
        $controller->runScene($params);
    }


    public function testRunSceneConflictWithForce()
    {
        global $_POST;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['header'])
            ->getMock();

        $_POST['force'] = 'true';
        $params = ['idScene' => 10];

        $root = vfsStream::setup('root');
        $pidFile = vfsStream::newFile('thread.pid')->at($root)->setContent('12345');

        $processManagerMock = $this->createMock(ProcessManager::class);
        $processManagerMock->expects($this->once())->method('kill')->with('12345');
        $processManagerMock->expects($this->once())->method('luch')->with('RunScene.php', 10);

        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('pidFile');
        $prop->setAccessible(true);
        $prop->setValue($controller, $pidFile->url());

        $controller->runScene($params);

        $this->assertFalse(file_exists($pidFile->url()));
    }


    public function testRunSceneNoProcess()
    {
        global $_POST;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['header'])
            ->getMock();

        $_POST['force'] = 'false';
        $params = ['idScene' => 10];

        $root = vfsStream::setup('root');
        $pidFile = vfsStream::newFile('thread.pid')->at($root)->setContent('');

        $processManagerMock = $this->createMock(ProcessManager::class);
        $processManagerMock->expects($this->once())->method('luch')->with('RunScene.php', 10);

        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('pidFile');
        $prop->setAccessible(true);
        $prop->setValue($controller, $pidFile->url());

        $this->expectOutputString(json_encode(['status'=>'success']));

        $controller->runScene($params);
    }






    public function testShowLog()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock Twig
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






    public function testGetLogContentFileExists()
    {
        // Création d’un faux dossier pour error.log
        $root = vfsStream::setup('root');
        $logFile = vfsStream::newFile('error.log')->at($root)->setContent('Log content test');

        // Redéfinir le chemin dans le controller via Reflection
        $controller = new SceneController();
        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('logFile');
        $prop->setAccessible(true);
        $prop->setValue($controller, $logFile->url());

        // On capture la sortie
        $this->expectOutputString(json_encode([
            'ok' => true,
            'log' => 'Log content test'
        ]));

        // On appelle la fonction
        $controller->getLogContent();
    }


    public function testGetLogContentFileNotExists()
    {
        $controller = new SceneController();

        $fakePath = '/non/existent/error.log';
        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('logFile');
        $prop->setAccessible(true);
        $prop->setValue($controller, $fakePath);

        $this->expectOutputString(json_encode([
            'ok' => true,
            'log' => "(No log file found: $fakePath)"
        ]));

        $controller->getLogContent();
    }






    public function testLogCallsShowLog()
    {
        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock du controller pour intercepter showLog
        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['showLog'])
            ->getMock();

        // Vérifie que showLog est appelé avec $params
        $controller->expects($this->once())
            ->method('showLog')
            ->with($params);

        // Appel de la fonction
        $controller->log($params);
    }






    public function testLogContentCallsGetLogContent()
    {
        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock du controller pour intercepter getLogContent
        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['getLogContent'])
            ->getMock();

        // Vérifie que getLogContent est appelé avec $params
        $controller->expects($this->once())
            ->method('getLogContent')
            ->with($params);

        // Appel de la fonction
        $controller->logContent($params);
    }






    public function testRemoveFixtureFormWithInvalidIds()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 'invalid', // invalide
            'idScene' => null           // invalide
        ];

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                SceneController::SPECTACLE_LIST_VIEW,
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && in_array(SceneController::INVALID_ID_SPECTACLE, $data['dVueError'])
                        && in_array(SceneController::INVALID_ID_SCENE, $data['dVueError']);
                })
            )
            ->willReturn('error html');

        $this->expectOutputString('error html');

        $controller->removeFixtureForm($params);
    }


    public function testRemoveFixtureFormSuccess()
    {
        global $twig;

        $controller = new SceneController();

        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock du service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->once())
            ->method('getFixtureInScene')
            ->with(10)
            ->willReturn([
                ['id' => 1, 'name' => 'Fixture 1'],
                ['id' => 2, 'name' => 'Fixture 2'],
            ]);

        // Injection du service dans le controller
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneRemoveFixtureForm.twig',
                [
                    'fixtures' => [
                        ['id' => 1, 'name' => 'Fixture 1'],
                        ['id' => 2, 'name' => 'Fixture 2'],
                    ],
                    'idSpectacle' => 5,
                    'idScene' => 10,
                ]
            )
            ->willReturn('form html');

        $this->expectOutputString('form html');

        $controller->removeFixtureForm($params);
    }


    public function testRemoveFixtureWithErrors()
    {
        global $twig;

        $controller = new SceneController();

        $_POST['idFixture'] = null; // invalide
        $params = [
            'idSpectacle' => 'invalid',
            'idScene' => null
        ];

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneRemoveFixtureForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && in_array(SceneController::INVALID_ID_SPECTACLE, $data['dVueError'])
                        && in_array(SceneController::INVALID_ID_SCENE, $data['dVueError'])
                        && in_array('Identifiant de projecteur invalide.', $data['dVueError']);
                })
            )
            ->willReturn('error html');

        $this->expectOutputString('error html');

        $controller->removeFixture($params);
    }


    public function testRemoveFixtureSuccess()
    {
        global $twig;

        $controller = $this->getMockBuilder(SceneController::class)
            ->onlyMethods(['showDetailScene'])
            ->getMock();

        $_POST['idFixture'] = '15-2';
        $params = [
            'idSpectacle' => 5,
            'idScene' => 10
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->once())
            ->method('removeFixtureFromScene')
            ->with(10, 15);

        // Injection du service
        $reflection = new ReflectionClass($controller);
        $prop = $reflection->getProperty('service');
        $prop->setAccessible(true);
        $prop->setValue($controller, $serviceMock);

        // showDetailScene doit être appelé
        $controller->expects($this->once())
            ->method('showDetailScene')
            ->with(['idSpectacle' => 5, 'idScene' => 10]);

        // Appel de la fonction
        $controller->removeFixture($params);
    }
}
