<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\IService;
use entities\ChannelType;

class FixtureControllerTest extends TestCase
{
    public function testConstructeurInitialiseService()
    {
        $controller = new FixtureController();

        $this->assertInstanceOf(FixtureController::class, $controller);
    }

    // Test de la méthode showPaginated avec aucune fixture
    public function testShowPaginated()
    {
        global $twig;

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('getFixturePaginated')
            ->willReturn([]);

        $serviceMock->method('getCountFixtures')
            ->willReturn(20);


        $controller = new FixtureController();

        // Remplacement de la propriété privée $service
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        // $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        // Mock de Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        // appel de la fonction
        $controller->showPaginated([]);
    }

    // Test de la méthode importFromQlc avec un fichier valide
    public function testImportFromQlcWithValidFile()
    {
        $controller = new FixtureController();

        // Mock du service
        $serviceMock = $this->createMock(IService::class);
        $serviceMock->method('importFixtureFromQlcFile')
            ->willReturn(['success' => true]);

        // Remplacement de la propriété privée $service
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        // $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        // Simuler un fichier uploadé valide
        $_FILES['qlcFixture'] = [
            'name' => 'fixtures.qxf',
            'type' => 'application/octet-stream',
            'tmp_name' => '/tmp/phpYzdqkD',
            'error' => UPLOAD_ERR_OK,
            'size' => 12345,
        ];

        // Mock de Twig
        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        // appel de la fonction
        $controller->importFromQlc();
    }

    // Test de la méthode importFromQlc avec un fichier invalide
    public function testImportFromQlcWithInvalidFile()
    {
        $controller = new FixtureController();

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('getFixturePaginated')
            ->willReturn([]);

        $serviceMock->method('getCountFixtures')
            ->willReturn(20);

        // Remplacer la propriété privée $service
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Simuler un fichier uploadé
        $_FILES['qlcFixture'] = [
            'name' => 'fixtures.txt',
            'type' => 'text/plain',
            'tmp_name' => '/tmp/phpYzdqkD',
            'error' => UPLOAD_ERR_OK,
            'size' => 12345,
        ];

        // Mock Twig
        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->importFromQlc();
    }

    // Test de la méthode importFromQlc avec un fichier non uploadé
    public function testImportFromQlcWithNoFile()
    {
        $controller = new FixtureController();

        $_FILES = []; // aucun fichier envoyé

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->method('getFixturePaginated')->willReturn([]);
        $serviceMock->method('getCountFixtures')->willReturn(20);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->importFromQlc();
    }

    // Test de la méthode importFromQlc avec une exception levée par le service
    public function testImportFromQlcWithServiceException()
    {
        $controller = new FixtureController();

        $_FILES['qlcFixture'] = [
            'name' => 'fixtures.qxf',
            'tmp_name' => '/tmp/file.qxf',
            'error' => UPLOAD_ERR_OK
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('importFixtureFromQlcFile')
            ->willThrowException(new Exception("Erreur import"));

        $serviceMock->method('getFixturePaginated')->willReturn([]);
        $serviceMock->method('getCountFixtures')->willReturn(20);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->importFromQlc();
    }

    // Test de la méthode importFromQlc avec un résultat d'import contenant des erreurs
    public function testImportFromQlcWithResultErrors()
    {
        $controller = new FixtureController();

        $_FILES['qlcFixture'] = [
            'name' => 'fixtures.qxf',
            'tmp_name' => '/tmp/file.qxf',
            'error' => UPLOAD_ERR_OK
        ];

        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('importFixtureFromQlcFile')
            ->willReturn([
                'success' => false,
                'errors' => ['fixture invalid']
            ]);

        $serviceMock->method('getFixturePaginated')->willReturn([]);
        $serviceMock->method('getCountFixtures')->willReturn(20);

        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->importFromQlc();
    }


    public function testAddFixtureForm()
    {
        global $twig;

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $expectedChannelTypes = [];
        foreach (ChannelType::cases() as $case) {
            $expectedChannelTypes[$case->value] = $case->value;
        }

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureAddForm.twig',
                [
                    'channelTypes' => $expectedChannelTypes
                ]
            )
            ->willReturn('html rendu');

        $controller = new FixtureController();

        $this->expectOutputString('html rendu');

        $controller->addFixtureForm();
    }

    public function testAddFixtureValid()
    {
        global $twig;

        $controller = new FixtureController();

        $_POST = [
            'name' => 'Fixture1',
            'manufacturer' => 'Brand',
            'reference' => 'Ref123',
            'modes' => ['mode1']
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('postFixture')
            ->with([
                'name' => 'Fixture1',
                'manufacturer' => 'Brand',
                'reference' => 'Ref123',
                'modes' => ['mode1']
            ]);

        // nécessaire pour showPaginated
        $serviceMock->method('getFixturePaginated')->willReturn([]);
        $serviceMock->method('getCountFixtures')->willReturn(20);

        // Injection via reflection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->addFixture();
    }



    // public function testAddFixtureWithErrors()
    // {
    //     global $twig;

    //     $controller = new FixtureController();

    //     $_POST = [
    //         'name' => null,
    //         'manufacturer' => null,
    //         'reference' => null,
    //         'modes' => []
    //     ];

    //     $serviceMock = $this->createMock(IService::class);

    //     $serviceMock->expects($this->never())
    //         ->method('postFixture');

    //     $reflection = new ReflectionClass($controller);
    //     $property = $reflection->getProperty('service');
    //     $property->setValue($controller, $serviceMock);

    //     $twig = $this->createMock(\Twig\Environment::class);

    //     $twig->expects($this->once())
    //         ->method('render')
    //         ->willReturn('html erreur');

    //     $this->expectOutputString('html erreur');

    //     $controller->addFixture();
    // }



    public function testDeleteFixture()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idFixture' => 5
        ];

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        // Vérifie que deleteFixture est appelé avec le bon id
        $serviceMock->expects($this->once())
            ->method('deleteFixture')
            ->with(5);

        // Nécessaire pour showPaginated
        $serviceMock->method('getFixturePaginated')->willReturn([]);
        $serviceMock->method('getCountFixtures')->willReturn(20);

        // Injection via reflection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->method('render')->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        // appel
        $controller->deleteFixture($params);
    }



    public function testUpdateFixtureForm()
    {
        global $twig;

        $controller = new FixtureController();

        $params = [
            'idFixture' => 10
        ];

        // Données simulées retournées par le service
        $fixtureData = [
            'fixture' => [
                'id' => 10,
                'name' => 'Fixture Test'
            ],
            'modes' => [
                ['name' => 'mode1'],
                ['name' => 'mode2']
            ]
        ];

        // Mock du service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->expects($this->once())
            ->method('getFixtureById')
            ->with(10)
            ->willReturn($fixtureData);

        // Injection via reflection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // Génération attendue des channelTypes
        $expectedChannelTypes = [];
        foreach (ChannelType::cases() as $case) {
            $expectedChannelTypes[$case->value] = $case->value;
        }

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureUpdateForm.twig',
                [
                    'fixture' => $fixtureData['fixture'],
                    'initialModeCount' => 2,
                    'existingModesJson' => json_encode($fixtureData['modes']),
                    'channelTypes' => $expectedChannelTypes
                ]
            )
            ->willReturn('html rendu');

        $this->expectOutputString('html rendu');

        $controller->updateFixtureForm($params);
    }


    public function testUpdateFixtureWithErrors()
    {
        global $twig;

        $controller = new FixtureController();

        $params = ['idFixture' => 5];

        // POST invalide
        $_POST = [
            'name' => [],
            'manufacturer' => [],
            'reference' => [],
            'modes' => [], // déclenche erreur
            'modeCount' => 2
        ];

        // Mock service
        $serviceMock = $this->createMock(IService::class);

        $serviceMock->method('getFixtureById')
            ->willReturn([
                'fixture' => ['id' => 5, 'name' => 'Test'],
                'modes' => []
            ]);

        // Injection
        $reflection = new ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setValue($controller, $serviceMock);

        // ChannelTypes attendu
        $expectedChannelTypes = [];
        foreach (ChannelType::cases() as $case) {
            $expectedChannelTypes[$case->value] = $case->value;
        }

        // Mock Twig
        $twig = $this->createMock(\Twig\Environment::class);

        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureUpdateForm.twig',
                $this->callback(function ($data) use ($expectedChannelTypes) {
                    return isset($data['dvueError']) &&
                        count($data['dvueError']) >= 1 &&
                        $data['fixture']['id'] === 5 &&
                        $data['initialModeCount'] == 2 &&
                        $data['existingModesJson'] === json_encode([]) &&
                        $data['channelTypes'] == $expectedChannelTypes;
                })
            )
            ->willReturn('html erreur');

        $this->expectOutputString('html erreur');

        $controller->updateFixture($params);
    }

    public function testUpdateFixtureValid()
{
    global $twig;

    $controller = new FixtureController();

    $params = ['idFixture' => 5];

    $_POST = [
        'name' => 'Fixture1',
        'manufacturer' => 'Brand',
        'reference' => 'Ref123',
        'modes' => [['mode' => 1]]
    ];

    // Mock service
    $serviceMock = $this->createMock(IService::class);

    $serviceMock->expects($this->once())
        ->method('putFixture')
        ->with(
            5,
            [
                'name' => 'Fixture1',
                'manufacturer' => 'Brand',
                'reference' => 'Ref123',
                'modes' => [['mode' => 1]]
            ]
        );

    // pour showPaginated
    $serviceMock->method('getFixturePaginated')->willReturn([]);
    $serviceMock->method('getCountFixtures')->willReturn(20);

    // Injection
    $reflection = new ReflectionClass($controller);
    $property = $reflection->getProperty('service');
    $property->setValue($controller, $serviceMock);

    // Mock Twig
    $twig = $this->createMock(\Twig\Environment::class);
    $twig->method('render')->willReturn('html rendu');

    $this->expectOutputString('html rendu');

    $controller->updateFixture($params);
}
}