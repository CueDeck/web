<?php

use PHPUnit\Framework\TestCase;
use controllers\SpectacleController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;

class SpectacleControllerTest extends TestCase
{
    public function testShowSpectacleList()
    {
        global $twig;

        $controller = new SpectacleController();

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getAllSpectacles')
            ->with(0, 20)
            ->willReturn(['spec1', 'spec2']);

        $serviceMock->expects($this->once())
            ->method('getCountSpectacles')
            ->willReturn(40);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig',
                $this->callback(function ($data) {
                    return $data['spectacles'] === ['spec1', 'spec2']
                        && $data['totalPages'] == 2
                        && $data['currentPage'] === 1;
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->showSpectacleList([]);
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


    public function testAddSpectacleWithError()
    {
        global $twig;

        $controller = new SpectacleController();

        $_POST['name'] = null;

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectacleAddForm.twig',
                $this->arrayHasKey('dVueError')
            )
            ->willReturn('ERROR');

        $this->expectOutputString('ERROR');

        $controller->addSpectacle();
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


    public function testUpdateSpectacleWithErrors()
    {
        global $twig;

        $controller = new SpectacleController();

        $_POST = [
            'id' => 5,
            'name' => null
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getSpectacleById')
            ->with(5)
            ->willReturn(['id' => 5]);

        $serviceMock->expects($this->never())
            ->method('putSpectacle');

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectacleUpdateForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && isset($data['spectacle']);
                })
            )
            ->willReturn('ERROR');

        $this->expectOutputString('ERROR');

        $controller->updateSpectacle();
    }



    /**
     * @runInSeparateProcess
     */
    public function testUpdateSpectacleValidationError()
    {
        global $twig;

        $_SESSION = [];

        $controller = new SpectacleController();

        // POST invalide
        $_POST['id'] = 5;
        $_POST['name'] = 123;

        // Mock service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('putSpectacle');
        $serviceMock->expects($this->once())
            ->method('getSpectacleById')
            ->with(5)
            ->willReturn(['id' => 5, 'name' => 'Ancien']);

        // Injection
        $ref = new \ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        // Mock Twig
        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectacleUpdateForm.twig',
                $this->callback(function ($arg) {
                    return isset($arg['dVueError']) &&
                        $arg['dVueError'][0] === 'Nom de spectacle invalide.' &&
                        isset($arg['spectacle']);
                })
            )->willReturn('HTML_FORM');
        $twig = $twigMock;

        // Capturer ce qui est echo
        ob_start();
        $controller->updateSpectacle();
        $output = ob_get_clean();

        $this->assertEquals('HTML_FORM', $output);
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



    public function testAddFixtureWithErrors()
    {
        global $twig;

        $controller = new SpectacleController();

        $_POST = [
            'idMode' => null,
            'address' => 'abc'
        ];

        $params = [
            'idSpectacle' => 'invalid'
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->never())
            ->method('postFixtureToSpectacle');

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureAddForm.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && isset($data['idSpectacle']);
                })
            )
            ->willReturn('ERROR');

        $this->expectOutputString('ERROR');

        $controller->addFixture($params);
    }


    


    public function testDeleteFixtureWithErrors()
    {
        global $twig;

        $controller = new SpectacleController();

        $params = [
            'idSpectacle' => 'invalid',
            'idFixture' => null
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->never())
            ->method('deleteFixtureFromSpectacle');

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixturesList.twig',
                $this->callback(function ($data) {
                    return isset($data['dVueError'])
                        && array_key_exists('idSpectacle', $data);
                })
            )
            ->willReturn('ERROR');

        $this->expectOutputString('ERROR');

        $controller->deleteFixture($params);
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

    
    public function testShowSpectacleFixtureConfigInvalidSpectacle()
    {
        $controller = $this->getMockBuilder(SpectacleController::class)
            ->onlyMethods(['showSpectacleList'])
            ->getMock();

        $controller->expects($this->once())
            ->method('showSpectacleList');

        $controller->showSpectacleFixtureConfig([
            'idSpectacle' => 'invalid',
            'idFixture' => 10
        ]);
    }



    public function testShowSpectacleFixtureConfigValid()
    {
        global $twig;

        $controller = new SpectacleController();

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixtureSpectacleConfig')
            ->with(10)
            ->willReturn(['config1', 'config2']);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureConfig.twig',
                $this->callback(function ($data) {
                    return $data['fixtureConfig'] === ['config1', 'config2']
                        && $data['idSpectacle'] === 5
                        && $data['idFixture'] === 10;
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->showSpectacleFixtureConfig([
            'idSpectacle' => 5,
            'idFixture' => 10
        ]);
    }




    




    public function testUpdateSpectacleFixtureConfigInvalidConfig()
    {
        global $twig;

        $controller = new SpectacleController();

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->never())
            ->method('putFixtureConfig');

        $serviceMock->expects($this->once())
            ->method('getFixtureSpectacleConfig')
            ->with(10)
            ->willReturn(['config1']);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/SpectacleFixtureConfig.twig',
                $this->callback(fn($data) =>
                    in_array('Configurations invalides.', $data['dVueError']) &&
                    $data['fixtureConfig'] === ['config1'] &&
                    $data['idFixture'] === 10
                )
            )
            ->willReturn('HTML');

        $_POST['config'] = 'not_array';

        $this->expectOutputString('HTML');

        $controller->updateSpectacleFixtureConfig([
            'idSpectacle' => 1,
            'idFixture' => 10
        ]);
    }

}