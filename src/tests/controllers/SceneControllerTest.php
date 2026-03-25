<?php

use PHPUnit\Framework\TestCase;
use controllers\SceneController;
use services\IService;
use entities\ChannelType;
use utils\ProcessManager;
use org\bovigo\vfs\vfsStream;

// class SceneControllerTest extends TestCase
// {
//     public function testConstructeurInitialiseService()
//     {
//         $controller = new SceneController();

//         $this->assertInstanceOf(SceneController::class, $controller);
//     }

//     public function testShowPaginatedSceneWithInvalidId()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'page' => 1
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'spectacle/SpectaclesList.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError']);
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->showPaginatedScene($params);
//     }

//     public function testShowPaginatedSceneValid()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'page' => 2
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getScenesPaginated')
//             ->with(5, 10, 10)
//             ->willReturn(['scene1', 'scene2']);

//         $serviceMock->expects($this->once())
//             ->method('getCountScenes')
//             ->with(5)
//             ->willReturn(20);

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneList.twig',
//                 $this->callback(function ($data) {
//                     return $data['idSpectacle'] == 5
//                         && $data['currentPage'] == 2
//                         && $data['totalPages'] == 2
//                         && isset($data['scenes']);
//                 })
//             )
//             ->willReturn('html ok');

//         $this->expectOutputString('html ok');

//         $controller->showPaginatedScene($params);
//     }




//     public function testAddSceneFormWithInvalidId()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc'
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 $controller->getSPECTALE_LIST_VIEW(),
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError']);
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->addSceneForm($params);
//     }


//     public function testAddSceneFormValid()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 10
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneAddForm.twig',
//                 [
//                     'idSpectacle' => 10
//                 ]
//             )
//             ->willReturn('html form');

//         $this->expectOutputString('html form');

//         $controller->addSceneForm($params);
//     }





//     public function testAddSceneWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc'
//         ];

//         $_POST = [
//             'name' => 123,
//             'time' => 456,
//             'fadeIn' => 'bad',
//             'fadeOut' => 'bad',
//             'intensity' => 'bad'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())->method('postScene');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneAddForm.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError'])
//                         && count($data['dVueError']) >= 1;
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->addScene($params);
//     }


//     public function testAddSceneValid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showPaginatedScene'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5
//         ];

//         $_POST = [
//             'name' => 'Scene 1',
//             'time' => '10:00',
//             'fadeIn' => 1,
//             'fadeOut' => 2,
//             'intensity' => 100
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('postScene')
//             ->with(
//                 5,
//                 $this->callback(function ($data) {
//                     return $data['name'] === 'Scene 1'
//                         && $data['time'] === '10:00'
//                         && $data['fadeIn'] === 1
//                         && $data['fadeOut'] === 2
//                         && $data['intensity'] === 100
//                         && isset($data['date']);
//                 })
//             );

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginatedScene')
//             ->with([
//                 'idSpectacle' => 5,
//                 'page' => 1
//             ]);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $controller->addScene($params);
//     }



//     public function testDeleteSceneWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'idScene' => 'xyz'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())->method('deleteScene');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneList.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError'])
//                         && count($data['dVueError']) >= 1
//                         && isset($data['idSpectacle']);
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->deleteScene($params);
//     }


//     public function testDeleteSceneValid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showPaginatedScene'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('deleteScene')
//             ->with(10);

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginatedScene')
//             ->with([
//                 'idSpectacle' => 5,
//                 'page' => 1
//             ]);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $controller->deleteScene($params);
//     }




//     public function testShowDetailSceneWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'idScene' => 'xyz'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())->method('getDetailScene');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 $controller->getSPECTALE_LIST_VIEW(),
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError']) && count($data['dVueError']) >= 1;
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->showDetailScene($params);
//     }


//     public function testShowDetailSceneValid()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getDetailScene')
//             ->with(10)
//             ->willReturn([
//                 'name' => 'Scene test'
//             ]);

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneDetail.twig',
//                 $this->callback(function ($data) {
//                     return $data['idSpectacle'] === 5
//                         && $data['idScene'] === 10
//                         && isset($data['detailScene']);
//                 })
//             )
//             ->willReturn('html detail');

//         $this->expectOutputString('html detail');

//         $controller->showDetailScene($params);
//     }






//     public function testAddFixtureFormWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'idScene' => 'xyz'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())
//             ->method('getFixtureNotInScene');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 $controller->getSPECTALE_LIST_VIEW(),
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError']) && count($data['dVueError']) >= 1;
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->addFixtureForm($params);
//     }


//     public function testAddFixtureFormValid()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getFixtureNotInScene')
//             ->with(10, 5)
//             ->willReturn(['fixture1', 'fixture2']);

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneAddFixtureForm.twig',
//                 [
//                     'fixtures' => ['fixture1', 'fixture2'],
//                     'idSpectacle' => 5,
//                     'idScene' => 10,
//                 ]
//             )
//             ->willReturn('html ok');

//         $this->expectOutputString('html ok');

//         $controller->addFixtureForm($params);
//     }






//     public function testAddFixtureToSceneWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'idScene' => 'xyz'
//         ];

//         $_POST = [
//             'idFixture' => 'bad-format'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())
//             ->method('postFixtureToScene');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneAddFixtureForm.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError']) && count($data['dVueError']) >= 1;
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->addFixture($params);
//     }


//     public function testAddFixtureToSceneValid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showDetailScene'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $_POST = [
//             'idFixture' => '3-2'
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('postFixtureToScene')
//             ->with(10, 3, 2);

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showDetailScene')
//             ->with([
//                 'idSpectacle' => 5,
//                 'idScene' => 10
//             ]);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $controller->addFixture($params);
//     }






//     public function testSaveConfigWithErrors()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 'abc',
//             'idScene' => 'xyz'
//         ];

//         $_POST = [
//             'config' => []
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())
//             ->method('updateConfig');

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneDetail.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError'])
//                         && count($data['dVueError']) >= 1
//                         && isset($data['idSpectacle'])
//                         && isset($data['idScene']);
//                 })
//             )
//             ->willReturn('html erreur');

//         $this->expectOutputString('html erreur');

//         $controller->saveConfig($params);
//     }


//     public function testSaveConfigValid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showDetailScene'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $_POST = [
//             'config' => [
//                 ['fixture' => 1, 'value' => 255],
//                 ['fixture' => 2, 'value' => 128]
//             ]
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('updateConfig')
//             ->with(10, $_POST['config']);

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showDetailScene')
//             ->with([
//                 'idSpectacle' => 5,
//                 'idScene' => 10
//             ]);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $controller->saveConfig($params);
//     }






//     public function testUpdateSceneForm()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getSceneById')
//             ->with(10)
//             ->willReturn([
//                 'name' => 'Scene test',
//                 'time' => '10:00'
//             ]);

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneUpdateForm.twig',
//                 [
//                     'idScene' => 10,
//                     'idSpectacle' => 5,
//                     'oldScene' => [
//                         'name' => 'Scene test',
//                         'time' => '10:00'
//                     ],
//                 ]
//             )
//             ->willReturn('html form');

//         $this->expectOutputString('html form');

//         $controller->updateSceneForm($params);
//     }






//     public function testUpdateSceneSuccess()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showPaginatedScene'])
//             ->getMock();

//         $_POST = [
//             'name' => 'Scene 1',
//             'time' => '10:00',
//             'fadeIn' => 1,
//             'fadeOut' => 2,
//             'intensity' => 80
//         ];

//         $params = [
//             'idSpectacle' => 1,
//             'idScene' => 2
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('updateScene')
//             ->with(
//                 2,
//                 $this->callback(function ($data) {
//                     return $data['name'] === 'Scene 1'
//                         && $data['time'] === '10:00'
//                         && $data['fadeIn'] === 1
//                         && $data['fadeOut'] === 2
//                         && $data['intensity'] === 80
//                         && isset($data['date']);
//                 })
//             );

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginatedScene')
//             ->with(['idSpectacle' => 1]);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->never())->method('render');

//         $controller->updateScene($params);
//     }





//     public function testShowLog()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneLog.twig',
//                 [
//                     'idSpectacle' => 5,
//                     'idScene' => 10,
//                 ]
//             )
//             ->willReturn('html log');

//         $this->expectOutputString('html log');

//         $controller->showLog($params);
//     }






//     public function testLogCallsShowLog()
//     {
//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showLog'])
//             ->getMock();

//         $controller->expects($this->once())
//             ->method('showLog')
//             ->with($params);

//         $controller->log($params);
//     }






//     public function testLogContentCallsGetLogContent()
//     {
//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['getLogContent'])
//             ->getMock();

//         $controller->expects($this->once())
//             ->method('getLogContent')
//             ->with($params);

//         $controller->logContent($params);
//     }




//     public function testRemoveFixtureFormSuccess()
//     {
//         global $twig;

//         $controller = new SceneController();

//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->once())
//             ->method('getFixtureInScene')
//             ->with(10)
//             ->willReturn([
//                 ['id' => 1, 'name' => 'Fixture 1'],
//                 ['id' => 2, 'name' => 'Fixture 2'],
//             ]);

//         $reflection = new ReflectionClass(SceneController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'scene/SceneRemoveFixtureForm.twig',
//                 [
//                     'fixtures' => [
//                         ['id' => 1, 'name' => 'Fixture 1'],
//                         ['id' => 2, 'name' => 'Fixture 2'],
//                     ],
//                     'idSpectacle' => 5,
//                     'idScene' => 10,
//                 ]
//             )
//             ->willReturn('form html');

//         $this->expectOutputString('form html');

//         $controller->removeFixtureForm($params);
//     }




//     public function testRemoveFixtureSuccess()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SceneController::class)
//             ->onlyMethods(['showDetailScene'])
//             ->getMock();

//         $_POST['idFixture'] = '15-2';
//         $params = [
//             'idSpectacle' => 5,
//             'idScene' => 10
//         ];

//         // Mock service
//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->once())
//             ->method('removeFixtureFromScene')
//             ->with(10, 15);

//         // Injection du service
//         $reflection = new ReflectionClass(SceneController::class);
//         $prop = $reflection->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         // showDetailScene doit être appelé
//         $controller->expects($this->once())
//             ->method('showDetailScene')
//             ->with(['idSpectacle' => 5, 'idScene' => 10]);

//         // Appel de la fonction
//         $controller->removeFixture($params);
//     }
// }
