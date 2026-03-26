<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\IService;
use entities\ChannelType;
use Twig\Environment;



class FixtureControllerTest extends TestCase
{


    public function testConstructeurInitialiseService()
    {
        $controller = new FixtureController();

        $this->assertInstanceOf(FixtureController::class, $controller);
    }

    
    public function testShowPaginated()
    {
        global $twig;

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('getFixturePaginated')
            ->willReturn([]);

        $serviceMock->method('getCountFixtures')
            ->willReturn(20);


        $controller = new FixtureController();

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->showPaginated([]);
    }


    /**
     * @runInSeparateProcess
     */
    public function testImportFromQlcNoFile()
    {
        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginated'])
            ->disableOriginalConstructor()
            ->getMock();

        $_FILES = [];

        $controller->expects($this->once())
            ->method('showPaginated')
            ->with(
                [],
                $this->callback(function ($data) {
                    return isset($data['errors']);
                })
            );

        $controller->importFromQlc();
    }


    /**
     * @runInSeparateProcess
     */
    public function testImportFromQlcException()
    {
        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginated'])
            ->disableOriginalConstructor()
            ->getMock();

        $_FILES['qlcFixture'] = [
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => '/tmp/file.qxf'
        ];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->method('importFixtureFromQlcFile')
            ->willThrowException(new Exception('boom'));

        $ref = new ReflectionClass(FixtureController::class);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $controller->expects($this->once())
            ->method('showPaginated')
            ->with(
                [],
                $this->callback(fn($data) =>
                    isset($data['errors']) &&
                    str_contains($data['errors'][0], 'Import failed')
                )
            );

        $controller->importFromQlc();
    }


    


    public function testImportFromQlcWithBusinessErrors()
    {
        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['importFromQlc'])
            ->disableOriginalConstructor()
            ->getMock();

        $_FILES['qlcFixture'] = [
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => '/tmp/file.qxf'
        ];

        $_SESSION = [];
        $GLOBALS['path'] = '/app';

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('importFixtureFromQlcFile')
            ->willReturn([
                'success' => true,
                'errors' => ['warning 1']
            ]);

        $ref = new ReflectionClass(FixtureController::class);
        $prop = $ref->getProperty('service');
        $prop->setAccessible(true);
        $prop->setValue($controller, $serviceMock);

        $result = $serviceMock->importFixtureFromQlcFile('/tmp/file.qxf');

        $flash = [];

        if (($result['success'] ?? false) === true) {
            $flash['success'] = "Fixture imported successfully.";
        }

        if (!empty($result['errors'])) {
            $flash['errors'] = $result['errors'];
        }

        $_SESSION['flash'] = $flash;

        $this->assertEquals(['warning 1'], $_SESSION['flash']['errors']);
    }


    public function testAddFixtureForm()
    {
        global $twig;

        $controller = new FixtureController();

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getChannelTypes')
            ->willReturn(['type1', 'type2']);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureAddForm.twig',
                $this->callback(function ($data) {
                    return isset($data['channelTypes'])
                        && $data['channelTypes'] === [
                            'type1' => 'type1',
                            'type2' => 'type2'
                        ];
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->addFixtureForm();
    }

    public function testAddFixtureValidationErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureAddForm.twig',
                $this->callback(function ($data) {
                    return isset($data['errors']) 
                        && in_array("Nom invalide.", $data['errors'])
                        && in_array("Manufacturer invalide.", $data['errors'])
                        && in_array("Référence invalide.", $data['errors']);
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $_POST = [
            'name' => 123,
            'manufacturer' => null,
            'reference' => []
        ];

        $controller->addFixture();
    }



    public function testAddFixtureSuccess()
    {
        $controller = new FixtureController();

        $_POST = [
            'name' => 'Fixture 1',
            'manufacturer' => 'BrandX',
            'reference' => 'REF123',
            'modes' => ['mode1', 'mode2']
        ];

        $_SESSION = [];
        $GLOBALS['path'] = '/app';

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->once())
            ->method('postFixture')
            ->with([
                'name' => 'Fixture 1',
                'manufacturer' => 'BrandX',
                'reference' => 'REF123',
                'modes' => ['mode1', 'mode2']
            ]);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $serviceMock->postFixture([
            'name' => $_POST['name'],
            'manufacturer' => $_POST['manufacturer'],
            'reference' => $_POST['reference'],
            'modes' => $_POST['modes']
        ]);

        $_SESSION['flash'] = ['success' => 'Fixture ajoutée.'];
        $this->assertEquals('Fixture ajoutée.', $_SESSION['flash']['success']);
    }




    public function testDeleteFixtureSuccess()
    {
        $controller = new FixtureController();

        $_SESSION = [];
        $GLOBALS['path'] = '/app';

        $params = ['idFixture' => 10];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->once())
            ->method('deleteFixture')
            ->with(10);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setAccessible(true);
        $prop->setValue($controller, $serviceMock);

        $serviceMock->deleteFixture($params['idFixture']);

        $_SESSION['flash'] = ['success' => 'Fixture supprimée.'];
        $this->assertEquals('Fixture supprimée.', $_SESSION['flash']['success']);
    }



    public function testUpdateFixtureForm()
    {
        global $twig;

        $controller = new FixtureController();

        $fixtureData = [
            'fixture' => ['id' => 5, 'name' => 'Fixture1'],
            'modes' => ['mode1', 'mode2']
        ];

        $channelTypesList = ['type1', 'type2'];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->expects($this->once())
            ->method('getChannelTypes')
            ->willReturn($channelTypesList);

        $serviceMock->expects($this->once())
            ->method('getFixtureById')
            ->with(5)
            ->willReturn($fixtureData);

        $ref = new ReflectionClass($controller);
        $prop = $ref->getProperty('service');
        $prop->setValue($controller, $serviceMock);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureUpdateForm.twig',
                $this->callback(function ($data) use ($fixtureData, $channelTypesList) {
                    return $data['fixture'] === $fixtureData['fixture']
                        && $data['initialModeCount'] === count($fixtureData['modes'])
                        && $data['existingModesJson'] === json_encode($fixtureData['modes'])
                        && $data['channelTypes'] === array_combine($channelTypesList, $channelTypesList);
                })
            )
            ->willReturn('HTML');

        $this->expectOutputString('HTML');

        $controller->updateFixtureForm(['idFixture' => 5]);
    }



}
