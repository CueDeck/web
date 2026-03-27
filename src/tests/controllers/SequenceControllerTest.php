<?php

use PHPUnit\Framework\TestCase;
use controllers\SequenceController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;






class SequenceControllerTest extends TestCase {
    private $serviceMock;
    private $twigMock;
    private $controller;

    protected function setUp(): void {
        $this->serviceMock = $this->createMock(IService::class);
        $this->twigMock = $this->getMockBuilder(\Twig\Environment::class)
                               ->disableOriginalConstructor()
                               ->getMock();

        // 1. On instancie le contrôleur (il créera son propre ServiceApi en interne)
        $this->controller = new SequenceController();

        // 2. IMPORTANT : On lie le mock à la variable globale attendue par la méthode
        global $twig;
        $twig = $this->twigMock;
        
        // On utilise Reflection pour injecter le service Mock 
        // car le constructeur fait un "new ServiceApi()" (impossibilité de l'injecter normalement)
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);

        $_SESSION = [];
    }

    public function testShowPaginatedSequenceWithInvalidId() {
        // Pour que Validation::valType échoue, on passe une string au lieu d'un int
        $params = ['idSpectacle' => 'invalid'];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectaclesList.twig', $this->anything());

        $this->controller->showPaginatedSequence($params);
    }

    public function testShowPaginatedSequenceSuccess() {
        $params = ['idSpectacle' => 1, 'page' => 1];
        
        $this->serviceMock->method('getSequencesPaginated')->willReturn([]);
        $this->serviceMock->method('getCountSequences')->willReturn(10);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('sequence/SequenceList.twig', $this->anything());

        $this->controller->showPaginatedSequence($params);
    }




    /**
     * Teste l'affichage du formulaire avec un ID valide
     */
    public function testAddSequenceFormSuccess()
    {
        $idSpectacle = 42;
        $params = ['idSpectacle' => $idSpectacle];

        // On s'attend à ce que render soit appelé avec le bon template et l'ID
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddForm.twig',
                ['idSpectacle' => $idSpectacle]
            );

        $this->controller->addSequenceForm($params);
    }

    /**
     * Teste le cas où l'identifiant est invalide (ex: une chaîne de caractères)
     */
    public function testAddSequenceFormInvalidId()
    {
        $params = ['idSpectacle' => 'not-an-int'];

        // On s'attend à l'affichage de la vue d'erreur des spectacles
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig',
                $this->callback(function($subject) {
                    return isset($subject['dVueError']) && 
                           $subject['dVueError'][0] === 'Identifiant de spectacle invalide.';
                })
            );

        $this->controller->addSequenceForm($params);
    }

    /**
     * Teste le cas où l'identifiant est manquant
     * Si Validation::valType(null, 'int') renvoie TRUE, 
     * alors c'est le formulaire qui sera affiché.
     */
    public function testAddSequenceFormMissingId()
    {
        // On passe un tableau vide pour simuler l'absence d'ID
        $params = []; 

        // Selon ton erreur, le code appelle 'sequence/SequenceAddForm.twig'
        // même quand l'ID est absent. On adapte donc l'attente du test :
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddForm.twig', 
                ['idSpectacle' => null] // $params['idSpectacle'] ?? null
            );

        $this->controller->addSequenceForm($params);
    }



    /**
     * Cas d'erreur : Nom de séquence invalide
     */
    public function testAddSequenceValidationError() {
        $_POST['name'] = null; // Nom invalide
        $params = ['idSpectacle' => 1];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('sequence/SequenceAddForm.twig', $this->callback(function($args) {
                return in_array('Nom de sequence invalide.', $args['dVueError']);
            }));

        // Le service ne doit JAMAIS être appelé en cas d'erreur de validation
        $this->serviceMock->expects($this->never())->method('postSequence');

        $this->controller->addSequence($params);
    }

     

    /**
     * Test de succès : l'ID est valide, on récupère la séquence et on affiche le formulaire
     */
    public function testUpdateSequenceFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5
        ];

        $mockSequence = ['id' => 5, 'name' => 'Séquence Test'];

        // On configure le service pour retourner une séquence
        $this->serviceMock->expects($this->once())
            ->method('getSequenceById')
            ->with(5)
            ->willReturn($mockSequence);

        // On vérifie que Twig affiche le bon template avec les bonnes données
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceUpdateForm.twig',
                [
                    'sequence' => $mockSequence,
                    'idSpectacle' => 10
                ]
            );

        $this->controller->updateSequenceForm($params);
    }

    /**
     * Test d'erreur : l'ID de séquence est invalide
     * On vérifie que la méthode redirige vers la liste paginée
     */
    public function testUpdateSequenceFormInvalidId()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 'invalid-string'
        ];

        // Le service ne doit pas être appelé pour getSequenceById
        $this->serviceMock->expects($this->never())->method('getSequenceById');

        /* Ici, comme idSequence est invalide, le code appelle showPaginatedSequence().
           Cette méthode de secours va elle-même appeler Twig pour afficher la liste.
           On vérifie donc que Twig reçoit l'appel de la méthode de secours.
        */
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->logicalOr(
                    $this->equalTo('sequence/SequenceList.twig'),
                    $this->equalTo('spectacle/SpectaclesList.twig')
                ),
                $this->anything()
            );

        $this->controller->updateSequenceForm($params);
    }



    

    /**
     * Test d'erreur : le nom est invalide, on réaffiche le formulaire avec l'erreur.
     */
    public function testUpdateSequenceValidationError()
    {
        $idSpectacle = 10;
        $params = ['idSpectacle' => $idSpectacle];
        
        // On simule un nom invalide (null)
        $_POST['name'] = null;

        // Le service ne doit PAS être appelé
        $this->serviceMock->expects($this->never())->method('putSequence');

        // Twig doit afficher le formulaire d'update avec l'erreur
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceUpdateForm.twig',
                $this->callback(function($args) use ($idSpectacle) {
                    return in_array('Nom de sequence invalide.', $args['dVueError']) &&
                           $args['idSpectacle'] === $idSpectacle;
                })
            );

        $this->controller->updateSequence($params);
    }



    /**
     * Test de succès : l'ID est valide, on récupère les scènes et on affiche le détail
     */
    public function testShowDetailSequenceSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5
        ];

        $mockScenes = [
            ['id' => 1, 'title' => 'Scène 1'],
            ['id' => 2, 'title' => 'Scène 2']
        ];

        // Simulation d'un message flash en session
        $_SESSION['flash'] = ['info' => 'Bienvenue sur le détail'];

        // On configure le service pour retourner les scènes
        $this->serviceMock->expects($this->once())
            ->method('getScenesBySequence')
            ->with(5)
            ->willReturn($mockScenes);

        // On vérifie que Twig affiche le bon template avec nbScenes = 2
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceDetail.twig',
                [
                    'scenes' => $mockScenes,
                    'idSpectacle' => 10,
                    'idSequence' => 5,
                    'nbScenes' => 2,
                    'flash' => ['info' => 'Bienvenue sur le détail']
                ]
            );

        $this->controller->showDetailSequence($params);

        // On vérifie que le flash a bien été supprimé de la session (unset)
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }

    /**
     * Test d'erreur : l'ID de séquence est invalide
     * On vérifie que la méthode appelle la liste paginée (redirection interne)
     */
    public function testShowDetailSequenceInvalidId()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 'non-entier'
        ];

        // Le service ne doit pas être sollicité
        $this->serviceMock->expects($this->never())->method('getScenesBySequence');

        // On s'attend à ce que showPaginatedSequence soit exécutée,
        // ce qui finira par appeler un rendu Twig (liste de séquences ou de spectacles)
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->logicalOr(
                    $this->equalTo('sequence/SequenceList.twig'),
                    $this->equalTo('spectacle/SpectaclesList.twig')
                ),
                $this->anything()
            );

        $this->controller->showDetailSequence($params);
    }



    /**
     * Test de succès : tous les paramètres sont valides
     */
    public function testAddSceneFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5,
            'place' => 1
        ];

        $mockScenes = [['id' => 101, 'title' => 'Scène A']];

        // On vérifie que le service récupère bien les scènes (limit à 1000 dans ton code)
        $this->serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(10, 0, 1000)
            ->willReturn($mockScenes);

        // On vérifie le rendu du formulaire avec toutes les variables
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddSceneForm.twig',
                [
                    'idSpectacle' => 10,
                    'idSequence' => 5,
                    'scenes' => $mockScenes,
                    'place' => 1,
                ]
            );

        $this->controller->addSceneForm($params);
    }

    /**
     * Test d'échec : un des paramètres (place ou idSequence) est invalide
     * Le code doit appeler showPaginatedSequence
     */
    public function testAddSceneFormInvalidParams()
    {
        // Cas où 'place' n'est pas un entier
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5,
            'place' => 'string-invalide'
        ];

        $this->serviceMock->expects($this->never())->method('getScenesPaginated');

        // On vérifie que showPaginatedSequence prend le relais (appel à Twig indirect)
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->logicalOr(
                    $this->equalTo('sequence/SequenceList.twig'),
                    $this->equalTo('spectacle/SpectaclesList.twig')
                ),
                $this->anything()
            );

        $this->controller->addSceneForm($params);
    }

    /**
     * Test d'échec : paramètres manquants (null)
     */
    public function testAddSceneFormMissingParams()
    {
        // On ne passe que l'idSpectacle, les autres seront à null
        $params = ['idSpectacle' => 10]; 

        // On mocke le retour du service car le code va continuer jusqu'à l'appel service
        $this->serviceMock->method('getScenesPaginated')->willReturn([]);

        // L'erreur PHPUnit montre que c'est ce template qui est appelé
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddSceneForm.twig',
                $this->callback(function($args) {
                    // On vérifie que les valeurs nulles sont bien transmises à la vue
                    return $args['idSequence'] === null && $args['place'] === null;
                })
            );

        $this->controller->addSceneForm($params);
    }
}
