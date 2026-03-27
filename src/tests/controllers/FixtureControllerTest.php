<?php

use PHPUnit\Framework\TestCase;
use controllers\FixtureController;
use services\IService;
use services\ServiceApi;
use entities\ChannelType;
use Twig\Environment;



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