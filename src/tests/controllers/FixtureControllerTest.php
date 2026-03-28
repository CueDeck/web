<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\ServiceApi;
use Twig\Environment;



class FixtureControllerTest extends TestCase
{
    private $twigMock;
    private $serviceMock;

    protected function setUp(): void
    {
        global $twig, $path;
        $path = '/mon-app';
        $twig = $this->createMock(Environment::class);
        $_SESSION = [];
        $_FILES = [];

        $this->controller = new FixtureController();
        $this->serviceMock = $this->createMock(ServiceApi::class);
        
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);
    }

    

    public function testShowPaginatedRenderDefaultPage(): void
    {
        global $twig;

        $fixturesData = [['id' => 1, 'name' => 'Fixture 1']];
        $totalFixtures = 25; 

        $this->serviceMock->expects($this->once())
            ->method('getFixturePaginated')
            ->with(0, 10)
            ->willReturn($fixturesData);

        $this->serviceMock->expects($this->once())
            ->method('getCountFixtures')
            ->willReturn($totalFixtures);

        $twig->expects($this->once())
            ->method('render')
            ->with('fixture/FixturesList.twig', [
                'fixtures' => $fixturesData,
                'currentPage' => 1,
                'totalPages' => 3.0,
                'flash' => []
            ])
            ->willReturn('html_content');

        $this->expectOutputString('html_content');

        $this->controller->showPaginated(['page' => 1]);
    }

    public function testShowPaginatedCalculatesCorrectOffset(): void
    {
        global $twig;

        $this->serviceMock->expects($this->once())
            ->method('getFixturePaginated')
            ->with(20, 10)
            ->willReturn([]);

        $this->serviceMock->method('getCountFixtures')->willReturn(50);

        $this->controller->showPaginated(['page' => 3]);
    }

    public function testShowPaginatedHandlesFlashFromSession(): void
    {
        global $twig;

        $_SESSION['flash'] = ['success' => 'Données enregistrées !'];

        $this->serviceMock->method('getFixturePaginated')->willReturn([]);
        $this->serviceMock->method('getCountFixtures')->willReturn(0);

        $twig->expects($this->once())
            ->method('render')
            ->with($this->anything(), $this->callback(function ($context) {
                return $context['flash'] === ['success' => 'Données enregistrées !'];
            }))
            ->willReturn('');

        $this->controller->showPaginated([]);

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }








    
    public function testImportFromQlcNoFileError(): void
    {
        $_FILES['qlcFixture'] = ['error' => UPLOAD_ERR_NO_FILE];

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginated'])
            ->getMock();
        
        $reflection = new \ReflectionClass(FixtureController::class);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $this->serviceMock);

        $controller->expects($this->once())
            ->method('showPaginated')
            ->with([], ['errors' => ["Please select a .qxf or .xml file exported from QLC+."]]);

        $controller->importFromQlc();
    }

    
    public function testImportFromQlcSuccess(): void
    {
        $_FILES['qlcFixture'] = [
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => '/tmp/phpY7a123'
        ];

        $this->serviceMock->expects($this->once())
            ->method('importFixtureFromQlcFile')
            ->with('/tmp/phpY7a123')
            ->willReturn(['success' => true]);

        $this->controller->importFromQlc();

        $this->assertEquals("Fixture imported successfully.", $_SESSION['flash']['success']);
    }

    
    public function testImportFromQlcHandlesException(): void
    {
        $_FILES['qlcFixture'] = [
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => '/tmp/bad_file'
        ];

        $this->serviceMock->method('importFixtureFromQlcFile')
            ->willThrowException(new \Exception("Invalid XML structure"));

        $controller = $this->getMockBuilder(FixtureController::class)
            ->onlyMethods(['showPaginated'])
            ->getMock();
            
        $reflection = new \ReflectionClass(FixtureController::class);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $this->serviceMock);

        $controller->expects($this->once())
            ->method('showPaginated')
            ->with([], ['errors' => ["Import failed: Invalid XML structure"]]);

        $controller->importFromQlc();
    }

    public function testAddFixtureFormRendersCorrectChannelTypes()
    {
        $inputTypes = ['Dimmer', 'Shutter', 'Color'];
        
        $expectedTypes = [
            'Dimmer' => 'Dimmer',
            'Shutter' => 'Shutter',
            'Color' => 'Color'
        ];

        $this->serviceMock->method('getChannelTypes')
            ->willReturn($inputTypes);

        global $twig;
        $twig = $this->createMock(Environment::class);
        
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureAddForm.twig',
                ['channelTypes' => $expectedTypes]
            )
            ->willReturn('RENDU_HTML_FORMULAIRE');

        $this->expectOutputString('RENDU_HTML_FORMULAIRE');
        
        $this->controller->addFixtureForm();
    }




    
    public function testAddFixtureValidationFails()
    {
        $_POST = [
            'name' => 123,
            'manufacturer' => 'Martin',
            'reference' => 'MAC Quantum',
            'modes' => []
        ];

        global $twig;
        $twig->expects($this->once())
            ->method('render')
            ->with('fixture/FixtureAddForm.twig', $this->callback(function($params) {
                return in_array("Nom invalide.", $params['errors']);
            }))
            ->willReturn('HTML_FORM_WITH_ERRORS');

        $this->expectOutputString('HTML_FORM_WITH_ERRORS');
        
        $this->controller->addFixture();
    }

    
    public function testAddFixtureSuccess(): void
    {
        $validData = [
            'name' => 'Viper',
            'manufacturer' => 'Martin',
            'reference' => 'Performance',
            'modes' => ['Standard', 'Extended']
        ];
        $_POST = $validData;

        $this->serviceMock->expects($this->once())
            ->method('postFixture')
            ->with($validData);

        $this->controller->addFixture();

        $this->assertEquals('Fixture ajoutée.', $_SESSION['flash']['success']);
    }



    public function testDeleteFixtureSuccess(): void
    {
        $idToDelete = 42;
        $params = ['idFixture' => $idToDelete];
        
        $GLOBALS['path'] = '/mon-app';

        $this->serviceMock->expects($this->once())
            ->method('deleteFixture')
            ->with($idToDelete);

        $this->controller->deleteFixture($params);

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Fixture supprimée.', $_SESSION['flash']['success']);
    }

    



    public function testUpdateFixtureSuccess(): void
    {
        $params = ['idFixture' => 123];
        $updateData = [
            'name' => 'Viper Performance',
            'manufacturer' => 'Martin',
            'reference' => 'V1.0',
            'modes' => [['name' => 'Extended', 'channels' => []]]
        ];
        $_POST = $updateData;

        $this->serviceMock->expects($this->once())
            ->method('putFixture')
            ->with(123, $updateData);

        $this->controller->updateFixture($params);

        $this->assertEquals('Fixture modifiée.', $_SESSION['flash']['success']);
    }


    public function testUpdateFixtureValidationError(): void
    {
        global $twig;

        $params = ['idFixture' => 123];
        $_POST = [
            'name' => 'Invalid Fixture',
            'manufacturer' => 'Martin',
            'reference' => 'REF',
            'modes' => [],
            'modeCount' => 1
        ];

        $this->serviceMock->method('getChannelTypes')
            ->willReturn(['Dimmer', 'Color']);
        
        $this->serviceMock->method('getFixtureById')
            ->with(123)
            ->willReturn(['fixture' => ['id' => 123, 'name' => 'Old Name']]);

        $twig->expects($this->once())
            ->method('render')
            ->with('fixture/FixtureUpdateForm.twig', $this->callback(function ($context) {
                $hasError = in_array("La fixture doit avoir au moins un mode.", $context['dvueError']);
                $hasChannelTypes = isset($context['channelTypes']['Dimmer']);
                $hasFixture = ($context['fixture']['id'] === 123);
                
                return $hasError && $hasChannelTypes && $hasFixture;
            }))
            ->willReturn('form_with_errors');

        $this->expectOutputString('form_with_errors');

        $this->controller->updateFixture($params);
    }
}