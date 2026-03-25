<?php

use PHPUnit\Framework\TestCase;
use controllers\SequenceController;
use services\IService;
use services\ServiceApi;

// class SequenceControllerTest extends TestCase
// {
//     public function testConstructeurInitialiseService()
//     {
//         $controller = new SequenceController();

//         $this->assertInstanceOf(SequenceController::class, $controller);
//     }

    
//     public function testShowPaginatedSequenceInvalidId()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 'abc'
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
//             ->willReturn('error');

//         $this->expectOutputString('error');

//         $controller->showPaginatedSequence($params);
//     }


//     public function testShowPaginatedSequenceValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'page' => 2
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getSequencesPaginated')
//             ->with(5, 10, 10)
//             ->willReturn(['seq1', 'seq2']);

//         $serviceMock->expects($this->once())
//             ->method('getCountSequences')
//             ->with(5)
//             ->willReturn(25);

//         $reflection = new ReflectionClass(SequenceController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->method('render')->willReturnCallback(function () use (&$result) {
//             $result = 'success';
//             return 'success';
//         });

//         $controller->showPaginatedSequence($params);

//         $this->assertEquals('success', $result);
//     }

//     public function testAddSequenceFormInvalidId()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 'abc'
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'spectacle/SpectaclesList.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError'])
//                         && $data['dVueError'][0] === 'Identifiant de spectacle invalide.';
//                 })
//             )
//             ->willReturn('error');

//         $this->expectOutputString('error');

//         $controller->addSequenceForm($params);

//         $this->addToAssertionCount(1);
//     }


//     public function testAddSequenceFormValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'sequence/SequenceAddForm.twig',
//                 [
//                     'idSpectacle' => 5
//                 ]
//             )
//             ->willReturn('form');

//         $this->expectOutputString('form');

//         $controller->addSequenceForm($params);

//         $this->addToAssertionCount(1);
//     }




//     public function testAddSequenceValid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $_POST = [
//             'name' => 'Sequence 1'
//         ];

//         $params = [
//             'idSpectacle' => 5
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('postSequence')
//             ->with(
//                 5,
//                 $this->callback(function ($data) {
//                     return $data['name'] === 'Sequence 1'
//                         && isset($data['dateCreation'])
//                         && isset($data['dateLastModif']);
//                 })
//             );

//         $reflection = new ReflectionClass(SequenceController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->never())->method('render');

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->addSequence($params);

//         $this->addToAssertionCount(1);
//     }


//     public function testDeleteSequenceValid()
//     {
//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('deleteSequence')
//             ->with(10);

//         $reflection = new ReflectionClass(SequenceController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->deleteSequence($params);

//         $this->addToAssertionCount(1);
//     }


//     public function testDeleteSequenceInvalid()
//     {
//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 'abc'
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->never())
//             ->method('deleteSequence');

//         $reflection = new ReflectionClass(SequenceController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->deleteSequence($params);

//         $this->addToAssertionCount(1);
//     }


//     public function testUpdateSequenceFormInvalidId()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 'abc'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())
//             ->method('getSequenceById');

//         $reflection = new ReflectionClass(SequenceController::class);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->never())->method('render');

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->updateSequenceForm($params);

//         $this->addToAssertionCount(1);
//     }

//     public function testUpdateSequenceFormValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10
//         ];

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getSequenceById')
//             ->with(10)
//             ->willReturn(['id' => 10, 'name' => 'Seq 1']);

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'sequence/SequenceUpdateForm.twig',
//                 [
//                     'sequence' => ['id' => 10, 'name' => 'Seq 1'],
//                     'idSpectacle' => 5,
//                 ]
//             )
//             ->willReturn('form');

//         $this->expectOutputString('form');

//         $controller->updateSequenceForm($params);

//         $this->addToAssertionCount(1);
//     }



//     public function testShowDetailSequenceInvalidId()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 'invalid'
//         ];

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->showDetailSequence($params);
//     }

//     public function testShowDetailSequenceValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10
//         ];

//         $serviceMock = $this->getMockBuilder(ServiceApi::class)
//             ->onlyMethods(['getScenesBySequence'])
//             ->getMock();

//         $serviceMock->expects($this->once())
//             ->method('getScenesBySequence')
//             ->with(10)
//             ->willReturn(['scene1', 'scene2']);

//         $reflection = new ReflectionClass($controller);
//         $prop = $reflection->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'sequence/SequenceDetail.twig',
//                 $this->callback(function ($data) use ($params) {
//                     return $data['idSpectacle'] === $params['idSpectacle']
//                         && $data['idSequence'] === $params['idSequence']
//                         && $data['nbScenes'] === 2
//                         && $data['scenes'] === ['scene1', 'scene2'];
//                 })
//             )
//             ->willReturn('html output');

//         $this->expectOutputString('html output');

//         $controller->showDetailSequence($params);
//     }


//     public function testAddSceneFormValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10,
//             'place' => 2
//         ];

//         $serviceMock = $this->getMockBuilder(ServiceApi::class)
//             ->onlyMethods(['getScenesPaginated'])
//             ->getMock();

//         $serviceMock->expects($this->once())
//             ->method('getScenesPaginated')
//             ->with(5, 0, 1000)
//             ->willReturn(['scene1', 'scene2']);

//         $reflection = new ReflectionClass($controller);
//         $prop = $reflection->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'sequence/SequenceAddSceneForm.twig',
//                 $this->callback(function ($data) use ($params) {
//                     return $data['idSpectacle'] === $params['idSpectacle']
//                         && $data['idSequence'] === $params['idSequence']
//                         && $data['place'] === $params['place']
//                         && $data['scenes'] === ['scene1', 'scene2'];
//                 })
//             )
//             ->willReturn('html output');

//         $this->expectOutputString('html output');

//         $controller->addSceneForm($params);
//     }

//     public function testAddSceneFormInvalid()
//     {
//         global $twig;

//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => null,
//             'place' => 'abc'
//         ];

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->addSceneForm($params);
//     }



//     public function testAddSceneValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $_POST = [
//             'idScene' => 3,
//             'place' => 1,
//         ];

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10,
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 $this->stringContains('SequenceDetail.twig'),
//                 $this->callback(function ($data) use ($params) {
//                     return isset($data['idSpectacle']) && $data['idSpectacle'] === $params['idSpectacle']
//                         && isset($data['idSequence']) && $data['idSequence'] === $params['idSequence'];
//                 })
//             )
//             ->willReturn('rendered output');

//         $this->expectOutputString('rendered output');

//         $controller->addScene($params);
//     }

//     public function testAddSceneInvalidIdSequence()
//     {
//         $controller = $this->getMockBuilder(SequenceController::class)
//             ->onlyMethods(['showPaginatedSequence'])
//             ->getMock();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 'abc'
//         ];

//         $controller->expects($this->once())
//             ->method('showPaginatedSequence')
//             ->with(['idSpectacle' => 5]);

//         $controller->addScene($params);
//     }

//     public function testAddSceneInvalidPostData()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10
//         ];

//         $_POST = [
//             'idScene' => 'abc',
//             'place' => 'xyz'
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'Error.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['dVueError'])
//                         && in_array('ID de scène invalide.', $data['dVueError'])
//                         && in_array('Place invalide.', $data['dVueError']);
//                 })
//             )
//             ->willReturn('error output');

//         $this->expectOutputString('error output');

//         $controller->addScene($params);
//     }


//     public function testRemoveSceneValid()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10,
//             'place' => 3,
//         ];

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 $this->stringContains('SequenceDetail.twig'),
//                 $this->callback(function ($data) use ($params) {
//                     return isset($data['idSpectacle']) && $data['idSpectacle'] === $params['idSpectacle']
//                         && isset($data['idSequence']) && $data['idSequence'] === $params['idSequence'];
//                 })
//             )
//             ->willReturn('rendered output');

//         $this->expectOutputString('rendered output');

//         $controller->removeScene($params);
//     }

//     public function testRemoveSceneInvalidIdScene()
//     {
//         global $twig;

//         $controller = new SequenceController();

//         $params = [
//             'idSpectacle' => 5,
//             'idSequence' => 10,
//             'place' => 'invalid',
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->never())->method('removeSceneFromSequence');

//         $reflection = new ReflectionClass($controller);
//         $prop = $reflection->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'Error.twig',
//                 $this->callback(fn($data) => in_array('ID de scène invalide.', $data['dVueError']))
//             )
//             ->willReturn('error output');

//         $this->expectOutputString('error output');

//         $controller->removeScene($params);
//     }
// }
