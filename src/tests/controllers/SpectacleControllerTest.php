<?php

use PHPUnit\Framework\TestCase;
use controllers\SpectacleController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;

class SpectacleControllerTest extends TestCase
{

    private $controller;
    private $serviceMock;

    protected function setUp(): void
    {
        global $twig;
        $twig = $this->createMock(Environment::class);
        
        $this->serviceMock = $this->createMock(IService::class);
        $this->controller = new SpectacleController();

        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);

        $_SESSION = [];
        $_POST = [];
    }


    public function testShowSpectacleListRendersCorrectData()
    {
        global $twig;

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->method('getCountSpectacles')->willReturn(25);
        $serviceMock->method('getAllSpectacles')->willReturn(['Spec1', 'Spec2']);

        $controller = new SpectacleController();

        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig',
                $this->callback(function ($params) {
                    $checkTotalPages = ($params['totalPages'] == 2.0);
                    $checkCount = (count($params['spectacles']) === 2);
                    
                    return $checkTotalPages && $checkCount;
                })
            );

        ob_start();
        $controller->showSpectacleList(['page' => 1]);
        ob_get_clean();
    }

    public function testFlashMessagesAreClearedAfterDisplay()
    {
        global $twig;
        $_SESSION['flash'] = ['success' => 'Bravo !'];

        $serviceMock = $this->createMock(IService::class);
        $controller = new SpectacleController($serviceMock);

        ob_start();
        $controller->showSpectacleList();
        ob_get_clean();

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }


    public function testAddSpectacleForm()
    {
        global $twig;

        $controller = new SpectacleController();

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectacleAddForm.twig')
            ->willReturn('FORM');

        $this->expectOutputString('FORM');

        $controller->addSpectacleForm();
    }


    


    public function testAddSpectacleFailsValidation()
    {
        global $twig;
        
        $_POST['name'] = null; 

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectacleAddForm.twig',
                $this->callback(function ($params) {
                    return in_array('Nom de spectacle invalide.', $params['dVueError']);
                })
            );

        $this->serviceMock->expects($this->never())->method('postSpectacle');

        $this->controller->addSpectacle();
    }

    
    public function testAddSpectacleSuccess()
    {
        $_POST['name'] = 'Mon Super Spectacle';
        $GLOBALS['path'] = '/mon-app';

        $this->serviceMock->expects($this->once())
            ->method('postSpectacle')
            ->with('Mon Super Spectacle');

        
        @$this->controller->addSpectacle();

        $this->assertEquals('Spectacle ajouté.', $_SESSION['flash']['success']);
    }


    




    public function testUpdateSpectacleFormInvalidId()
    {
        $controller = $this->getMockBuilder(SpectacleController::class)
            ->onlyMethods(['showSpectacleList'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showSpectacleList');

        $controller->updateSpectacleForm(['idSpectacle' => 'invalid']);
    }


    public function testUpdateSpectacleFormValid()
    {
        global $twig;

        $controller = new SpectacleController();

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getSpectacleById')
            ->with(5)
            ->willReturn(['id' => 5]);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectacleUpdateForm.twig',
                $this->arrayHasKey('spectacle')
            )
            ->willReturn('FORM');

        $this->expectOutputString('FORM');

        $controller->updateSpectacleForm(['idSpectacle' => 5]);
    }


    


    
    public function testUpdateSpectacleFailsValidation()
    {
        global $twig;
        
        $_POST['id'] = 42;
        $_POST['name'] = null;

        $this->serviceMock->expects($this->once())
            ->method('getSpectacleById')
            ->with(42)
            ->willReturn(['id' => 42, 'name' => 'Ancien Nom']);

        $twig->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectacleUpdateForm.twig', $this->anything());

         $this->serviceMock->expects($this->never())
            ->method('putSpectacle');

        ob_start();
        $this->controller->updateSpectacle();
        ob_end_clean();
    }

    
    public function testUpdateSpectacleSuccess()
    {
        $_POST['id'] = 42;
        $_POST['name'] = 'Nouveau Nom';
        $GLOBALS['path'] = '/app';

        $this->serviceMock->expects($this->once())
            ->method('putSpectacle')
            ->with(42, 'Nouveau Nom');

        ob_start();
        @$this->controller->updateSpectacle();
        ob_end_clean();

        $this->assertEquals('Spectacle modifié.', $_SESSION['flash']['success']);
    }


    public function testDeleteSpectacleWithValidId()
    {
        $id = 123;

        $this->serviceMock->expects($this->once())
            ->method('deleteSpectacle')
            ->with($id);

        ob_start();
        @$this->controller->deleteSpectacle(['idSpectacle' => $id]);
        ob_end_clean();

        $this->assertEquals('Spectacle supprimé.', $_SESSION['flash']['success']);
    }

    
    public function testDeleteSpectacleWithInvalidId()
    {
        $idInvalide = "pas-un-nombre";

        $this->serviceMock->expects($this->never())
            ->method('deleteSpectacle');

        ob_start();
        @$this->controller->deleteSpectacle(['idSpectacle' => $idInvalide]);
        ob_end_clean();

        $this->assertEquals('Spectacle supprimé.', $_SESSION['flash']['success']);
    }



    public function testShowFixtureSpectacleInvalidId()
    {
        $controller = $this->getMockBuilder(SpectacleController::class)
            ->onlyMethods(['showSpectacleList'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showSpectacleList');

        $controller->showFixtureSpectacle(['idSpectacle' => 'invalid']);
    }


    public function testShowFixtureSpectacleValid()
    {
        global $twig;

        $controller = new SpectacleController();

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixturesBySpectacle')
            ->with(5)
            ->willReturn(['fixture1', 'fixture2']);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixturesList.twig',
                $this->callback(function ($data) {
                    return $data['fixtures'] === ['fixture1', 'fixture2']
                        && $data['idSpectacle'] === 5;
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->showFixtureSpectacle(['idSpectacle' => 5]);
    }



    public function testAddFixtureFormInvalidId()
    {
        $controller = $this->getMockBuilder(SpectacleController::class)
            ->onlyMethods(['showSpectacleList'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showSpectacleList');

        $controller->addFixtureForm(['idSpectacle' => 'invalid']);
    }




    public function testAddFixtureFormValid()
    {
        global $twig;

        $controller = new SpectacleController();

        $fixture1 = $this->getMockBuilder(stdClass::class)
            ->addMethods(['getId'])
            ->getMock();
        $fixture1->method('getId')->willReturn(1);

        $fixture2 = $this->getMockBuilder(stdClass::class)
            ->addMethods(['getId'])
            ->getMock();
        $fixture2->method('getId')->willReturn(2);

        $fixtures = [$fixture1, $fixture2];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixturePaginated')
            ->with(0, 1000)
            ->willReturn($fixtures);

        $serviceMock->expects($this->exactly(2))
            ->method('getAllModesByFixture')
            ->willReturnMap([
                [1, ['mode1']],
                [2, ['mode2']]
            ]);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureAddForm.twig',
                $this->callback(function ($data) {
                    return $data['idSpectacle'] === 5
                        && count($data['fixtures']) === 2
                        && isset($data['modes'][1])
                        && isset($data['modes'][2]);
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->addFixtureForm(['idSpectacle' => 5]);
    }



    



   
    public function testAddFixtureFailsValidation()
    {
        global $twig;

        $params = ['idSpectacle' => 10];
        $_POST['idMode'] = "invalide"; 
        $_POST['address'] = 5;

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureAddForm.twig',
                $this->callback(function ($data) {
                    return in_array('Identifiant de mode invalide.', $data['dVueError']) &&
                           $data['idSpectacle'] === 10;
                })
            );

        $this->serviceMock->expects($this->never())->method('postFixtureToSpectacle');

        $this->controller->addFixture($params);
    }

    
    public function testAddFixtureSuccess()
    {
        $params = ['idSpectacle' => 10];
        $_POST['idMode'] = 2;
        $_POST['address'] = 101;

        $this->serviceMock->expects($this->once())
            ->method('postFixtureToSpectacle')
            ->with(10, 2, 101);

        ob_start();
        @$this->controller->addFixture($params);
        ob_end_clean();

        $this->assertEquals('Fixture ajoutée au spectacle.', $_SESSION['flash']['success']);
    }


    


    public function testDeleteFixtureFailsValidation()
    {
        global $twig;

        $params = [
            'idSpectacle' => 10,
            'idFixture' => 'abc'
        ];

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixturesList.twig',
                $this->callback(function ($data) {
                    return in_array('Identifiant de mode invalide.', $data['dVueError']) &&
                           $data['idSpectacle'] === 10;
                })
            );

        $this->serviceMock->expects($this->never())->method('deleteFixtureFromSpectacle');

        $this->controller->deleteFixture($params);
    }

    
    public function testDeleteFixtureSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idFixture' => 50
        ];

        $this->serviceMock->expects($this->once())
            ->method('deleteFixtureFromSpectacle')
            ->with(50);

        ob_start();
        @$this->controller->deleteFixture($params);
        ob_end_clean();

        $this->assertEquals('Fixture supprimée du spectacle.', $_SESSION['flash']['success']);
    }

    



    public function testRunSpectacleInvalidId()
    {
        $controller = $this->getMockBuilder(SpectacleController::class)
            ->onlyMethods(['showSpectacleList'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showSpectacleList');

        $controller->runSpectacle(['idSpectacle' => 'invalid']);
    }

    
    


    public function testShowSpectacleFixtureConfigSuccess()
    {
        global $twig;

        $params = ['idSpectacle' => 1, 'idFixture' => 42];
        $mockConfig = ['color' => 'red', 'intensity' => 100];

        $this->serviceMock->expects($this->once())
            ->method('getFixtureSpectacleConfig')
            ->with(42)
            ->willReturn($mockConfig);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureConfig.twig',
                $this->callback(function ($data) use ($mockConfig) {
                    return $data['fixtureConfig'] === $mockConfig &&
                           $data['idSpectacle'] === 1 &&
                           $data['idFixture'] === 42;
                })
            );

        ob_start();
        $this->controller->showSpectacleFixtureConfig($params);
        ob_end_clean();
    }

    
    public function testShowSpectacleFixtureConfigInvalidSpectacleId()
    {
        $params = ['idSpectacle' => 'invalid', 'idFixture' => 42];

        $this->serviceMock->expects($this->never())->method('getFixtureSpectacleConfig');

        
        ob_start();
        $this->controller->showSpectacleFixtureConfig($params);
        ob_end_clean();
    }
    



    



    public function testUpdateFixtureConfigFailsValidation()
    {
        global $twig;

        $params = ['idSpectacle' => 1, 'idFixture' => 42];
        $_POST['config'] = "pas-un-tableau";

        $this->serviceMock->expects($this->once())
            ->method('getFixtureSpectacleConfig')
            ->with(42)
            ->willReturn(['current' => 'config']);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureConfig.twig',
                $this->callback(function ($data) {
                    return in_array('Configurations invalides.', $data['dVueError']) &&
                           $data['idFixture'] === 42;
                })
            );

        $this->serviceMock->expects($this->never())->method('putFixtureConfig');

        $this->controller->updateSpectacleFixtureConfig($params);
    }

    
    public function testUpdateFixtureConfigSuccess()
    {
        $params = ['idSpectacle' => 1, 'idFixture' => 42];
        $validConfigs = ['intensity' => 80, 'color' => '#FFFFFF'];
        $_POST['config'] = $validConfigs;

        $this->serviceMock->expects($this->once())
            ->method('putFixtureConfig')
            ->with(42, $validConfigs);

        ob_start();
        @$this->controller->updateSpectacleFixtureConfig($params);
        ob_end_clean();

        $this->assertEquals('Configuration enregistrée.', $_SESSION['flash']['success']);
    }

}