<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\IService;
use services\ServiceApi;
use entities\ChannelType;
use Twig\Environment;



// class FixtureControllerTest extends TestCase
// {


//     public function testConstructeurInitialiseService()
//     {
//         $controller = new FixtureController();

//         $this->assertInstanceOf(FixtureController::class, $controller);
//     }

    
//     public function testShowPaginated()
//     {
//         global $twig;

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->method('getFixturePaginated')
//             ->willReturn([]);

//         $serviceMock->method('getCountFixtures')
//             ->willReturn(20);


//         $controller = new FixtureController();

//         $reflection = new ReflectionClass($controller);
//         $property = $reflection->getProperty('service');
//         $property->setValue($controller, $serviceMock);

//         $twig = $this->createMock(Environment::class);
//         $twig->method('render')
//             ->willReturn('html rendu');

//         $this->expectOutputString('html rendu');

//         $controller->showPaginated([]);
//     }


//     /**
//      * @runInSeparateProcess
//      */
//     public function testImportFromQlcNoFile()
//     {
//         $controller = $this->getMockBuilder(FixtureController::class)
//             ->onlyMethods(['showPaginated'])
//             ->disableOriginalConstructor()
//             ->getMock();

//         $_FILES = [];

//         $controller->expects($this->once())
//             ->method('showPaginated')
//             ->with(
//                 [],
//                 $this->callback(function ($data) {
//                     return isset($data['errors']);
//                 })
//             );

//         $controller->importFromQlc();
//     }


//     /**
//      * @runInSeparateProcess
//      */
//     public function testImportFromQlcException()
//     {
//         $controller = $this->getMockBuilder(FixtureController::class)
//             ->onlyMethods(['showPaginated'])
//             ->disableOriginalConstructor()
//             ->getMock();

//         $_FILES['qlcFixture'] = [
//             'error' => UPLOAD_ERR_OK,
//             'tmp_name' => '/tmp/file.qxf'
//         ];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->method('importFixtureFromQlcFile')
//             ->willThrowException(new Exception('boom'));

//         $ref = new ReflectionClass(FixtureController::class);
//         $prop = $ref->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $controller->expects($this->once())
//             ->method('showPaginated')
//             ->with(
//                 [],
//                 $this->callback(fn($data) =>
//                     isset($data['errors']) &&
//                     str_contains($data['errors'][0], 'Import failed')
//                 )
//             );

//         $controller->importFromQlc();
//     }


    


//     public function testImportFromQlcWithBusinessErrors()
//     {
//         $controller = $this->getMockBuilder(FixtureController::class)
//             ->onlyMethods(['importFromQlc'])
//             ->disableOriginalConstructor()
//             ->getMock();

//         $_FILES['qlcFixture'] = [
//             'error' => UPLOAD_ERR_OK,
//             'tmp_name' => '/tmp/file.qxf'
//         ];

//         $_SESSION = [];
//         $GLOBALS['path'] = '/app';

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('importFixtureFromQlcFile')
//             ->willReturn([
//                 'success' => true,
//                 'errors' => ['warning 1']
//             ]);

//         $ref = new ReflectionClass(FixtureController::class);
//         $prop = $ref->getProperty('service');
//         $prop->setAccessible(true);
//         $prop->setValue($controller, $serviceMock);

//         $result = $serviceMock->importFixtureFromQlcFile('/tmp/file.qxf');

//         $flash = [];

//         if (($result['success'] ?? false) === true) {
//             $flash['success'] = "Fixture imported successfully.";
//         }

//         if (!empty($result['errors'])) {
//             $flash['errors'] = $result['errors'];
//         }

//         $_SESSION['flash'] = $flash;

//         $this->assertEquals(['warning 1'], $_SESSION['flash']['errors']);
//     }


//     public function testAddFixtureForm()
//     {
//         global $twig;

//         $controller = new FixtureController();

//         $serviceMock = $this->createMock(IService::class);

//         $serviceMock->expects($this->once())
//             ->method('getChannelTypes')
//             ->willReturn(['type1', 'type2']);

//         $ref = new ReflectionClass($controller);
//         $prop = $ref->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $twig = $this->createMock(\Twig\Environment::class);

//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'fixture/FixtureAddForm.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['channelTypes'])
//                         && $data['channelTypes'] === [
//                             'type1' => 'type1',
//                             'type2' => 'type2'
//                         ];
//                 })
//             )
//             ->willReturn('HTML');

//         $this->expectOutputString('HTML');

//         $controller->addFixtureForm();
//     }

//     public function testAddFixtureValidationErrors()
//     {
//         global $twig;

//         $controller = new FixtureController();

//         $twig = $this->createMock(\Twig\Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'fixture/FixtureAddForm.twig',
//                 $this->callback(function ($data) {
//                     return isset($data['errors']) 
//                         && in_array("Nom invalide.", $data['errors'])
//                         && in_array("Manufacturer invalide.", $data['errors'])
//                         && in_array("Référence invalide.", $data['errors']);
//                 })
//             )
//             ->willReturn('HTML');

//         $this->expectOutputString('HTML');

//         $_POST = [
//             'name' => 123,
//             'manufacturer' => null,
//             'reference' => []
//         ];

//         $controller->addFixture();
//     }



//     public function testAddFixtureSuccess()
//     {
//         $controller = new FixtureController();

//         $_POST = [
//             'name' => 'Fixture 1',
//             'manufacturer' => 'BrandX',
//             'reference' => 'REF123',
//             'modes' => ['mode1', 'mode2']
//         ];

//         $_SESSION = [];
//         $GLOBALS['path'] = '/app';

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->once())
//             ->method('postFixture')
//             ->with([
//                 'name' => 'Fixture 1',
//                 'manufacturer' => 'BrandX',
//                 'reference' => 'REF123',
//                 'modes' => ['mode1', 'mode2']
//             ]);

//         $ref = new ReflectionClass($controller);
//         $prop = $ref->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $serviceMock->postFixture([
//             'name' => $_POST['name'],
//             'manufacturer' => $_POST['manufacturer'],
//             'reference' => $_POST['reference'],
//             'modes' => $_POST['modes']
//         ]);

//         $_SESSION['flash'] = ['success' => 'Fixture ajoutée.'];
//         $this->assertEquals('Fixture ajoutée.', $_SESSION['flash']['success']);
//     }




//     public function testDeleteFixtureSuccess()
//     {
//         $controller = new FixtureController();

//         $_SESSION = [];
//         $GLOBALS['path'] = '/app';

//         $params = ['idFixture' => 10];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->once())
//             ->method('deleteFixture')
//             ->with(10);

//         $ref = new ReflectionClass($controller);
//         $prop = $ref->getProperty('service');
//         $prop->setAccessible(true);
//         $prop->setValue($controller, $serviceMock);

//         $serviceMock->deleteFixture($params['idFixture']);

//         $_SESSION['flash'] = ['success' => 'Fixture supprimée.'];
//         $this->assertEquals('Fixture supprimée.', $_SESSION['flash']['success']);
//     }



//     public function testUpdateFixtureForm()
//     {
//         global $twig;

//         $controller = new FixtureController();

//         $fixtureData = [
//             'fixture' => ['id' => 5, 'name' => 'Fixture1'],
//             'modes' => ['mode1', 'mode2']
//         ];

//         $channelTypesList = ['type1', 'type2'];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->expects($this->once())
//             ->method('getChannelTypes')
//             ->willReturn($channelTypesList);

//         $serviceMock->expects($this->once())
//             ->method('getFixtureById')
//             ->with(5)
//             ->willReturn($fixtureData);

//         $ref = new ReflectionClass($controller);
//         $prop = $ref->getProperty('service');
//         $prop->setValue($controller, $serviceMock);

//         $twig = $this->createMock(Environment::class);
//         $twig->expects($this->once())
//             ->method('render')
//             ->with(
//                 'fixture/FixtureUpdateForm.twig',
//                 $this->callback(function ($data) use ($fixtureData, $channelTypesList) {
//                     return $data['fixture'] === $fixtureData['fixture']
//                         && $data['initialModeCount'] === count($fixtureData['modes'])
//                         && $data['existingModesJson'] === json_encode($fixtureData['modes'])
//                         && $data['channelTypes'] === array_combine($channelTypesList, $channelTypesList);
//                 })
//             )
//             ->willReturn('HTML');

//         $this->expectOutputString('HTML');

//         $controller->updateFixtureForm(['idFixture' => 5]);
//     }



// }


class FixtureControllerTest extends TestCase
{
    private $twigMock;
    private $serviceMock;

    protected function setUp(): void
    {
        // 1. Initialisation des globales
        global $twig, $path;
        $path = '/mon-app';
        $twig = $this->createMock(Environment::class);
        $_SESSION = [];
        $_FILES = [];

        // 2. Création du contrôleur et injection du Mock via Réflexion
        $this->controller = new FixtureController();
        $this->serviceMock = $this->createMock(ServiceApi::class);
        
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);
    }

    public function testShowPaginated()
    {
        // 1. Préparation du Mock du Service
        $serviceMock = $this->createMock(ServiceApi::class);
        
        // On force le retour en INT (pour éviter l'erreur de type string)
        $serviceMock->method('getFixturePaginated')->willReturn(['fixture1']);
        $serviceMock->method('getCountFixtures')->willReturn(10); // Retourne un INT

        // 2. Préparation du Mock de Twig
        global $twig;
        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturn('HTML_CONTENU');

        // 3. Instanciation du Contrôleur
        $controller = new FixtureController();

        // 4. ASTUCE : Injection du mock dans la propriété PRIVÉE via Réflexion
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($controller, $serviceMock);

        // 5. Exécution avec capture du echo
        $this->expectOutputString('HTML_CONTENU');
        $controller->showPaginated(['page' => 1]);
    }
    


    /**
     * Test cas d'erreur : Aucun fichier uploadé
     */
    public function testImportFromQlcNoFile()
    {
        // On s'attend à ce que showPaginated soit appelé (via le rendu Twig)
        // car la méthode s'arrête si $_FILES est vide.
        global $twig;
        $twig->expects($this->once())->method('render');

        $this->controller->importFromQlc();
        
        // Pas besoin de vérifier le "return", on vérifie l'effet de bord (appel Twig)
    }

    

    /**
     * Test cas d'erreur : Exception durant l'import
     */
    public function testImportFromQlcException()
    {
        $_FILES['qlcFixture'] = [
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => '/tmp/error_file'
        ];

        $this->serviceMock->method('importFixtureFromQlcFile')
            ->willThrowException(new \Exception("Fichier corrompu"));

        global $twig;
        $twig->expects($this->once())
             ->method('render')
             ->with($this->anything(), $this->callback(function($params) {
                 return strpos($params['flash']['errors'][0], 'Fichier corrompu') !== false;
             }));

        $this->controller->importFromQlc();
    }

    public function testAddFixtureFormRendersCorrectChannelTypes()
    {
        // Données d'entrée simulées
        $inputTypes = ['Dimmer', 'Shutter', 'Color'];
        
        // Résultat attendu après le foreach (associatif)
        $expectedTypes = [
            'Dimmer' => 'Dimmer',
            'Shutter' => 'Shutter',
            'Color' => 'Color'
        ];

        // Configuration du Mock du service
        $this->serviceMock->method('getChannelTypes')
            ->willReturn($inputTypes);

        // Configuration du Mock de Twig
        global $twig;
        $twig = $this->createMock(\Twig\Environment::class);
        
        // On vérifie que render() est appelé avec le bon template et les données formatées
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureAddForm.twig',
                ['channelTypes' => $expectedTypes]
            )
            ->willReturn('RENDU_HTML_FORMULAIRE');

        // Exécution : on capture le echo
        $this->expectOutputString('RENDU_HTML_FORMULAIRE');
        
        $this->controller->addFixtureForm();
    }




    /**
     * Test : Validation échoue (Nom manquant/invalide)
     */
    public function testAddFixtureValidationFails()
    {
        // On simule des données POST invalides
        $_POST = [
            'name' => 123, // Pas un string
            'manufacturer' => 'Martin',
            'reference' => 'MAC Quantum',
            'modes' => []
        ];

        global $twig;
        // On s'attend à ce que le formulaire soit ré-affiché avec des erreurs
        $twig->expects($this->once())
            ->method('render')
            ->with('fixture/FixtureAddForm.twig', $this->callback(function($params) {
                return in_array("Nom invalide.", $params['errors']);
            }))
            ->willReturn('HTML_FORM_WITH_ERRORS');

        $this->expectOutputString('HTML_FORM_WITH_ERRORS');
        
        $this->controller->addFixture();
    }



    public function testUpdateFixtureFormRendersWithCorrectData()
    {
        // 1. Préparation des données simulées
        $idTest = 123;
        $mockTypes = ['Dimmer', 'RGB'];
        $mockFixtureData = [
            'fixture' => ['id' => 123, 'name' => 'Spot 250'],
            'modes' => [
                ['name' => '8ch', 'channels' => 8],
                ['name' => '12ch', 'channels' => 12]
            ]
        ];

        // 2. Configuration du mock Service
        $this->serviceMock->method('getChannelTypes')
            ->willReturn($mockTypes);
            
        $this->serviceMock->expects($this->once())
            ->method('getFixtureById')
            ->with($idTest)
            ->willReturn($mockFixtureData);

        // 3. Configuration du mock Twig
        global $twig;
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureUpdateForm.twig',
                $this->callback(function ($params) use ($mockFixtureData) {
                    // On vérifie que les transformations (count et json_encode) sont correctes
                    return $params['initialModeCount'] === 2 &&
                           $params['existingModesJson'] === json_encode($mockFixtureData['modes']) &&
                           $params['channelTypes'] === ['Dimmer' => 'Dimmer', 'RGB' => 'RGB'];
                })
            )
            ->willReturn('HTML_UPDATE_FORM');

        // 4. Exécution
        $this->expectOutputString('HTML_UPDATE_FORM');
        $this->controller->updateFixtureForm(['idFixture' => $idTest]);
    }




    /**
     * Test : Échec de validation (pas de modes fournis)
     * On vérifie que le formulaire est rechargé avec les erreurs.
     */
    public function testUpdateFixtureValidationError()
    {
        $idTest = 10;
        $params = ['idFixture' => $idTest];
        
        // On simule des données POST valides en type mais SANS modes
        $_POST = [
            'name' => 'Wash LED',
            'manufacturer' => 'Clay Paky',
            'reference' => 'K20',
            'modes' => [], // Déclenche l'erreur "au moins un mode"
            'modeCount' => 0
        ];

        // Mocks pour le rechargement du formulaire en cas d'erreur
        $this->serviceMock->method('getChannelTypes')->willReturn(['Beam']);
        $this->serviceMock->method('getFixtureById')->with($idTest)->willReturn([
            'fixture' => ['id' => $idTest, 'name' => 'Ancien Nom'],
            'modes' => []
        ]);

        global $twig;
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'fixture/FixtureUpdateForm.twig',
                $this->callback(function ($args) {
                    return in_array("La fixture doit avoir au moins un mode.", $args['dvueError']) &&
                           $args['initialModeCount'] === 0;
                })
            )
            ->willReturn('FORM_ERROR_HTML');

        $this->expectOutputString('FORM_ERROR_HTML');
        $this->controller->updateFixture($params);
    }

    
}