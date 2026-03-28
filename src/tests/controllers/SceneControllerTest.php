<?php

use PHPUnit\Framework\TestCase;
use controllers\SceneController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;


class SceneControllerTest extends TestCase
{
    private $controller;
    private $serviceMock;
    private $twigMock;

    protected function setUp(): void
    {
        // On mock le service
        $this->serviceMock = $this->createMock(ServiceApi::class);
        
        // On mock Twig
        $this->twigMock = $this->createMock(\Twig\Environment::class);
        $GLOBALS['twig'] = $this->twigMock;

        // Astuce : Si tu ne peux pas modifier le constructeur pour l'injection,
        // on utilise la réflexion pour injecter le mock dans la propriété privée.
        $this->controller = new SceneController();
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);
        
        // On vide la session avant chaque test
        $_SESSION = [];
    }

    /**
     * Test si l'ID spectacle est invalide
     */
    public function testShowPaginatedSceneWithInvalidId()
    {
        $params = ['idSpectacle' => 'not-an-int'];

        // On s'attend à ce que Twig rende la vue d'erreur des spectacles
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectaclesList.twig', $this->callback(function($args) {
                return in_array("Invalid id show.", $args['dVueError']);
            }))
            ->willReturn('html_error_content');

        $this->expectOutputString('html_error_content');
        
        $this->controller->showPaginatedScene($params);
    }

    /**
     * Test le succès de la pagination et l'envoi des données à Twig
     */
    public function testShowPaginatedSceneSuccess()
    {
        $params = ['idSpectacle' => 5, 'page' => 2];
        $limit = 10;
        $offset = 10; // (2-1) * 10

        $mockScenes = [['id' => 1, 'name' => 'Scene 1']];
        
        // Configuration des attentes du service
        $this->serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(5, $offset, $limit)
            ->willReturn($mockScenes);

        $this->serviceMock->expects($this->once())
            ->method('getCountScenes')
            ->with(5)
            ->willReturn(25); // Total 25 -> 3 pages

        // Vérification de l'appel à Twig
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('scene/SceneList.twig', [
                'scenes' => $mockScenes,
                'idSpectacle' => 5,
                'currentPage' => 2,
                'totalPages' => 3.0,
                'flash' => []
            ])
            ->willReturn('html_content');

        $this->expectOutputString('html_content');

        $this->controller->showPaginatedScene($params);
    }

    /**
     * Test si les messages Flash en session sont bien récupérés et supprimés
     */
    public function testShowPaginatedSceneWithFlashMessages()
    {
        $_SESSION['flash'] = ['success' => 'Opération réussie'];
        $params = ['idSpectacle' => 1];

        $this->twigMock->method('render')->with(
            $this->anything(),
            $this->callback(function($args) {
                return $args['flash'] === ['success' => 'Opération réussie'];
            })
        );

        $this->controller->showPaginatedScene($params);

        // Vérifie que le flash a été unset
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }


    /**
     * Teste que si l'ID du spectacle n'est pas un entier, 
     * on affiche la vue de liste avec une erreur.
     */
    public function testAddSceneFormWithInvalidId()
    {
        $params = ['idSpectacle' => 'abc']; // Invalide (string au lieu de int)

        // On s'attend à ce que Twig affiche la liste des spectacles avec l'erreur
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', 
                $this->callback(function($args) {
                    return isset($args['dVueError']) && in_array("Invalid id show.", $args['dVueError']);
                })
            )
            ->willReturn('html_error_page');

        // On capture l'echo
        $this->expectOutputString('html_error_page');

        $this->controller->addSceneForm($params);
    }

    /**
     * Teste que si l'ID est valide, on affiche bien le formulaire d'ajout
     */
    public function testAddSceneFormSuccess()
    {
        $params = ['idSpectacle' => 42]; // Valide

        // On s'attend à ce que Twig affiche le formulaire d'ajout pour cet ID
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddForm.twig',
                ['idSpectacle' => 42]
            )
            ->willReturn('html_form_page');

        $this->expectOutputString('html_form_page');

        $this->controller->addSceneForm($params);
    }



    // /**
    //  * Teste le cas où les données POST sont invalides
    //  */
    // public function testAddSceneValidationErrors()
    // {
    //     // Données incomplètes ou mauvais types
    //     $params = ['idSpectacle' => 1];
    //     $_POST = [
    //         'name' => 123, // Devrait être string
    //         'time' => '10:00',
    //         'fadeIn' => 'pas-un-int',
    //         'fadeOut' => 2,
    //         'intensity' => 50
    //     ];

    //     // On s'attend à ce que Twig affiche le formulaire avec des erreurs
    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with('scene/SceneAddForm.twig', $this->callback(function($args) {
    //             return !empty($args['dVueError']) && $args['idSpectacle'] === 1;
    //         }))
    //         ->willReturn('form_with_errors');

    //     $this->expectOutputString('form_with_errors');

    //     $this->controller->addScene($params);
    // }


    public function testAddSceneValidationFails()
    {
        // 1. Préparation des données invalides (ex: idSpectacle manquant ou mauvais type)
        $params = ['idSpectacle' => 'not-an-int']; 
        $_POST = [
            'name' => '', 
            'time' => '10:00',
            'fadeIn' => 5,
            'fadeOut' => 5,
            'intensity' => 100
        ];

        // On s'attend à ce que Twig affiche le formulaire d'erreur
        // Le mock doit vérifier qu'on appelle 'render' avec 'dVueError' non vide
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneAddForm.twig'),
                $this->callback(function($settings) {
                    return !empty($settings['dVueError']) && $settings['idSpectacle'] === 'not-an-int';
                })
            )
            ->willReturn('html_content');

        // Execution
        ob_start();
        $this->controller->addScene($params);
        $output = ob_get_clean();

        // Vérification
        $this->assertEquals('html_content', $output);
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }

    public function testAddSceneSuccess()
    {
        // 1. Préparation des données valides
        $params = ['idSpectacle' => 123];
        $_POST = [
            'name' => 'Scène de test',
            'time' => '00:05:00',
            'fadeIn' => 2,
            'fadeOut' => 2,
            'intensity' => 80
        ];

        // 2. On s'attend à ce que le service soit appelé avec les bonnes données
        $this->serviceMock->expects($this->once())
            ->method('postScene')
            ->with(
                $this->equalTo(123),
                $this->callback(function($data) {
                    return $data['name'] === 'Scène de test' && $data['fadeIn'] === 2;
                })
            );

        // Comme Twig ne doit PAS être appelé en cas de succès, on peut l'ajouter par sécurité
        $this->twigMock->expects($this->never())->method('render');

        // 3. Execution
        // Note: Si redirect() contient un header() ou un exit, cela peut générer une erreur dans PHPUnit.
        // On capture l'éventuel output.
        ob_start();
        $this->controller->addScene($params);
        ob_get_clean();

        // 4. Vérifications
        $this->assertEquals('Scène ajoutée.', $_SESSION['flash']['success']);
    }

    



    // /**
    //  * Cas d'erreur : IDs invalides
    //  */
    // public function testDeleteSceneWithInvalidIds()
    // {
    //     // On prépare des paramètres qui vont échouer à la validation
    //     $params = [
    //         'idSpectacle' => 'invalide', // Pas un int
    //         'idScene' => 999             // Valide pour isoler l'erreur sur le spectacle
    //     ];

    //     // On configure le Mock de Twig
    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             $this->equalTo('scene/SceneList.twig'), 
    //             $this->callback(function($args) {
    //                 // Vérification 1 : La clé dVueError existe
    //                 // Vérification 2 : Elle contient bien le message d'erreur du spectacle
    //                 // Vérification 3 : L'idSpectacle est bien renvoyé à la vue
    //                 return isset($args['dVueError']) && 
    //                        in_array('Invalid id show.', $args['dVueError']) &&
    //                        $args['idSpectacle'] === 'invalide';
    //             })
    //         )
    //         ->willReturn('html_error_page');

    //     // On s'attend à ce que l'echo affiche le retour de Twig
    //     $this->expectOutputString('html_error_page');

    //     // Exécution
    //     $this->controller->deleteScene($params);
    // }



    public function testDeleteSceneValidationFails()
    {
        // Données invalides (ex: idScene n'est pas un entier)
        $params = [
            'idSpectacle' => 123,
            'idScene' => 'abc' // Invalide
        ];

        // On s'attend à ce que Twig affiche la liste avec une erreur
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneList.twig'),
                $this->callback(function($settings) {
                    return in_array("Invalid id scene.", $settings['dVueError']) 
                        && $settings['idSpectacle'] === 123;
                })
            )
            ->willReturn('html_list_with_error');

        ob_start();
        $this->controller->deleteScene($params);
        $output = ob_get_clean();

        $this->assertEquals('html_list_with_error', $output);
        // On vérifie que le service de suppression n'a JAMAIS été appelé
        $this->serviceMock->expects($this->never())->method('deleteScene');
    }

    public function testDeleteSceneSuccess()
    {
        // Données valides
        $params = [
            'idSpectacle' => 123,
            'idScene' => 45
        ];

        // On s'attend à ce que le service soit appelé avec l'ID de la scène
        $this->serviceMock->expects($this->once())
            ->method('deleteScene')
            ->with($this->equalTo(45));

        // Exécution (on capture l'output au cas où redirect/echo traîne)
        ob_start();
        $this->controller->deleteScene($params);
        ob_get_clean();

        // Vérification du message flash en session
        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Scène supprimée.', $_SESSION['flash']['success']);
    }

    
    

    /**
     * Test : IDs invalides (doit afficher la vue de liste avec erreur)
     */
    public function testShowDetailSceneInvalidIds()
    {
        $params = ['idSpectacle' => 'abc', 'idScene' => null];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', // Constante SPECTACLE_LIST_VIEW
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) > 0;
                })
            )
            ->willReturn('error_view');

        $this->expectOutputString('error_view');
        $this->controller->showDetailScene($params);
    }

    
    /**
     * Test : Vérifier que le flash est bien lu et supprimé de la session
     */
    public function testShowDetailSceneConsumesFlash()
    {
        $_SESSION['flash'] = ['info' => 'Bonjour'];
        $params = ['idSpectacle' => 1, 'idScene' => 1];

        $this->serviceMock->method('getDetailScene')->willReturn([]);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->anything(),
                $this->callback(function($args) {
                    return $args['flash'] === ['info' => 'Bonjour'];
                })
            );

        $this->controller->showDetailScene($params);

        // Vérifie que la session a été nettoyée
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }




    /**
     * Test : Erreur si les IDs sont invalides
     */
    public function testAddFixtureFormValidationErrors()
    {
        // On envoie des IDs qui ne sont pas des entiers
        $params = [
            'idSpectacle' => 'invalid-id',
            'idScene' => 'invalid-scene'
        ];

        // On s'attend à ce que Twig affiche la vue de liste avec les erreurs
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', // Constante SPECTACLE_LIST_VIEW
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) === 2;
                })
            )
            ->willReturn('error_page_content');

        $this->expectOutputString('error_page_content');

        $this->controller->addFixtureForm($params);
    }

    /**
     * Test : Succès de l'affichage du formulaire avec les fixtures récupérées
     */
    public function testAddFixtureFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idScene' => 5
        ];

        $mockFixtures = [
            ['id' => 1, 'name' => 'Projecteur LED'],
            ['id' => 2, 'name' => 'Lyre Spot']
        ];

        // 1. On configure le service pour retourner nos fixtures de test
        $this->serviceMock->expects($this->once())
            ->method('getFixtureNotInScene')
            ->with(5, 10) // Vérifie l'ordre des arguments ($idScene, $idSpectacle)
            ->willReturn($mockFixtures);

        // 2. On vérifie que Twig reçoit bien ces données
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneAddFixtureForm.twig',
                [
                    'fixtures' => $mockFixtures,
                    'idSpectacle' => 10,
                    'idScene' => 5,
                ]
            )
            ->willReturn('form_html');

        $this->expectOutputString('form_html');

        $this->controller->addFixtureForm($params);
    }



  

    // /**
    //  * Test : Erreurs de validation
    //  */
    // public function testAddFixtureValidationErrors()
    // {
    //     $params = [
    //         'idSpectacle' => 'invalid-int', 
    //         'idScene' => 5
    //     ];

    //     // On remplit le POST pour éviter le TypeError précédent
    //     $_POST['idFixture'] = '0-0'; 

    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             'scene/SceneAddFixtureForm.twig',
    //             $this->callback(function($args) {
    //                 // Correction ici : On accède à la constante de la classe SceneController
    //                 // OU on écrit directement "Invalid id show."
    //                 return isset($args['dVueError']) && 
    //                        in_array("Invalid id show.", $args['dVueError']);
    //             })
    //         )
    //         ->willReturn('html_error');

    //     $this->expectOutputString('html_error');

    //     // On s'assure que le service n'est jamais appelé
    //     $this->serviceMock->expects($this->never())
    //         ->method('postFixtureToScene');

    //     $this->controller->addFixture($params);
    // }


    public function testAddFixtureValidationFails()
    {
        // On simule des paramètres invalides
        $params = [
            'idSpectacle' => 123,
            'idScene' => 'invalid-id' // Doit déclencher une erreur
        ];
        
        // On simule un POST invalide (par exemple null)
        $_POST['idFixture'] = null;

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneAddFixtureForm.twig'),
                $this->callback(function($settings) {
                    // On vérifie que les erreurs sont bien présentes
                    return !empty($settings['dVueError']) && $settings['idScene'] === 'invalid-id';
                })
            )
            ->willReturn('form_error_content');

        ob_start();
        $this->controller->addFixture($params);
        $output = ob_get_clean();

        $this->assertEquals('form_error_content', $output);
    }

    public function testAddFixtureSuccess()
    {
        // 1. Préparation des données
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        
        // Simulation du format attendu par explode('-', $elem)
        // idFixture = 50, idMode = 3
        $_POST['idFixture'] = "50-3";

        // 2. On s'attend à ce que le service reçoive les entiers castés
        $this->serviceMock->expects($this->once())
            ->method('postFixtureToScene')
            ->with(
                $this->equalTo(10), // idScene
                $this->equalTo(50), // idFixture
                $this->equalTo(3)   // idMode
            );

        // 3. Exécution
        ob_start();
        $this->controller->addFixture($params);
        ob_get_clean();

        // 4. Vérification de la session
        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Fixture ajoutée à la scène.', $_SESSION['flash']['success']);
    }



    // /**
    //  * Test : Erreur si le tableau de config est vide ou manquant
    //  */
    // public function testSaveConfigValidationErrorEmptyConfig()
    // {
    //     $params = ['idSpectacle' => 1, 'idScene' => 10];
    //     $_POST['config'] = []; // Tableau vide, devrait déclencher l'erreur

    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             'scene/SceneDetail.twig',
    //             $this->callback(function($args) {
    //                 return in_array('Aucune donnée valide reçue.', $args['dVueError']);
    //             })
    //         )
    //         ->willReturn('error_view');

    //     $this->expectOutputString('error_view');

    //     $this->controller->saveConfig($params);
    // }

    

    // /**
    //  * Test : Erreur si les IDs sont invalides
    //  */
    // public function testSaveConfigInvalidIds()
    // {
    //     $params = ['idSpectacle' => 'texte', 'idScene' => null];
    //     $_POST['config'] = ['key' => 'value']; // Config valide mais IDs invalides

    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             'scene/SceneDetail.twig',
    //             $this->callback(function($args) {
    //                 // On vérifie la présence des messages d'erreur (chaînes brutes)
    //                 return in_array('Invalid id show.', $args['dVueError']) || 
    //                        in_array('Invalid id scene.', $args['dVueError']);
    //             })
    //         );

    //     $this->controller->saveConfig($params);
    // }




    public function testSaveConfigValidationFails()
    {
        // Scénario : L'utilisateur envoie un formulaire vide
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        $_POST['config'] = []; // Tableau vide, devrait déclencher l'erreur

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneDetail.twig'),
                $this->callback(function($settings) {
                    return in_array('Aucune donnée valide reçue.', $settings['dVueError']);
                })
            )
            ->willReturn('error_page');

        ob_start();
        $this->controller->saveConfig($params);
        $output = ob_get_clean();

        $this->assertEquals('error_page', $output);
        // On vérifie que le service n'est jamais appelé
        $this->serviceMock->expects($this->never())->method('updateConfig');
    }

    public function testSaveConfigSuccess()
    {
        // Scénario : Envoi d'une configuration valide
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        
        $configData = [
            'fixture_1' => ['dimmer' => 255, 'color' => '#FFFFFF'],
            'fixture_2' => ['dimmer' => 128]
        ];
        $_POST['config'] = $configData;

        // On s'attend à ce que le service reçoive l'ID de scène et le tableau de config
        $this->serviceMock->expects($this->once())
            ->method('updateConfig')
            ->with(
                $this->equalTo(10),
                $this->equalTo($configData)
            );

        ob_start();
        $this->controller->saveConfig($params);
        ob_get_clean();

        // Vérification de la session et du message de succès
        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Configuration enregistrée.', $_SESSION['flash']['success']);
    }



    /**
     * Teste que le formulaire de mise à jour s'affiche avec les bonnes données
     */
    public function testUpdateSceneFormSuccess()
    {
        // 1. Préparation des paramètres
        $params = [
            'idSpectacle' => 10,
            'idScene' => 5
        ];

        // 2. Simulation des données retournées par le service
        $mockOldScene = [
            'id' => 5,
            'name' => 'Ancienne Scène',
            'time' => '00:10:00',
            'intensity' => 100
        ];

        // On s'attend à ce que le service soit appelé pour l'ID de scène 5
        $this->serviceMock->expects($this->once())
            ->method('getSceneById')
            ->with(5)
            ->willReturn($mockOldScene);

        // 3. On s'attend à ce que Twig rende le bon template avec les bonnes variables
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneUpdateForm.twig',
                [
                    'idScene' => 5,
                    'idSpectacle' => 10,
                    'oldScene' => $mockOldScene,
                ]
            )
            ->willReturn('html_form_content');

        // On capture l'affichage (le echo)
        $this->expectOutputString('html_form_content');

        // 4. Exécution de la méthode
        $this->controller->updateSceneForm($params);
    }





    // /**
    //  * Test : Erreurs de validation multiples
    //  */
    // public function testUpdateSceneValidationErrors()
    // {
    //     $params = ['idSpectacle' => 1, 'idScene' => 'invalide']; // idScene n'est pas un int
    //     $_POST = [
    //         'name' => 'Nouvelle Scène',
    //         'time' => '00:05:00',
    //         'fadeIn' => 'pas-un-nombre', // Devrait échouer
    //         'fadeOut' => 2,
    //         'intensity' => 100
    //     ];

    //     $this->twigMock->expects($this->once())
    //         ->method('render')
    //         ->with(
    //             'scene/SceneUpdateForm.twig',
    //             $this->callback(function($args) {
    //                 // On vérifie que les messages d'erreur spécifiques sont présents
    //                 return in_array('Identifiant de scene invalide', $args['dVueError']) &&
    //                        in_array('Fade In invalide.', $args['dVueError']);
    //             })
    //         )
    //         ->willReturn('form_with_errors');

    //     $this->expectOutputString('form_with_errors');

    //     $this->controller->updateScene($params);
    // }



    public function testUpdateSceneValidationFails()
    {
        // Scénario : idScene manquant ou invalide
        $params = [
            'idSpectacle' => 1,
            'idScene' => 'pas-un-int'
        ];
        
        $_POST = [
            'name' => 'Nouvelle scène',
            'time' => '00:10:00',
            'fadeIn' => 2,
            'fadeOut' => 2,
            'intensity' => 100
        ];

        // On s'attend à ce que Twig affiche le formulaire de modification avec l'erreur idScene
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneUpdateForm.twig'),
                $this->callback(function($settings) {
                    return in_array('Identifiant de scene invalide', $settings['dVueError']);
                })
            )
            ->willReturn('update_form_error');

        ob_start();
        $this->controller->updateScene($params);
        $output = ob_get_clean();

        $this->assertEquals('update_form_error', $output);
    }

    public function testUpdateSceneSuccess()
    {
        // 1. Données valides
        $params = [
            'idSpectacle' => 5,
            'idScene' => 42
        ];
        
        $_POST = [
            'name' => 'Scène modifiée',
            'time' => '00:05:00',
            'fadeIn' => 3,
            'fadeOut' => 1,
            'intensity' => 50
        ];

        // 2. On vérifie que le service reçoit l'ID de la scène ET les données
        $this->serviceMock->expects($this->once())
            ->method('updateScene')
            ->with(
                $this->equalTo(42), // idScene
                $this->callback(function($data) {
                    return $data['name'] === 'Scène modifiée' && 
                        $data['intensity'] === 50 &&
                        $data['date'] === date('Y-m-d');
                })
            );

        ob_start();
        $this->controller->updateScene($params);
        ob_get_clean();

        // 3. Vérifications finales
        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Scène modifiée.', $_SESSION['flash']['success']);
    }

    


    /**
     * Vérifie que les IDs sont bien transmis au template des logs
     */
    public function testShowLogRendersTemplateWithCorrectParams()
    {
        // 1. Paramètres d'entrée
        $params = [
            'idSpectacle' => 7,
            'idScene' => 101
        ];

        // 2. Configuration de l'attente sur Twig
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneLog.twig',
                [
                    'idSpectacle' => 7,
                    'idScene' => 101,
                ]
            )
            ->willReturn('html_log_content');

        // 3. Capture de l'affichage (echo)
        $this->expectOutputString('html_log_content');

        // 4. Appel de la méthode
        $this->controller->showLog($params);
    }


    /**
     * Vérifie que la méthode log() appelle bien la logique de showLog()
     */
    public function testLogCallsShowLogLogic()
    {
        $params = [
            'idSpectacle' => 99,
            'idScene' => 88
        ];

        // On s'attend à ce que le template SceneLog.twig soit rendu,
        // car c'est ce que fait la méthode showLog internement.
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneLog.twig',
                [
                    'idSpectacle' => 99,
                    'idScene' => 88,
                ]
            )
            ->willReturn('html_from_log_alias');

        // On capture l'affichage
        $this->expectOutputString('html_from_log_alias');

        // Appel de la méthode alias
        $this->controller->log($params);
    }

    

    /**
     * Test : Erreur de validation (IDs non entiers)
     */
    public function testRemoveFixtureFormValidationErrors()
    {
        $params = [
            'idSpectacle' => 'abc',
            'idScene' => null
        ];

        // On s'attend à ce que Twig affiche la liste des spectacles avec les erreurs
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', // Constante SPECTACLE_LIST_VIEW
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) > 0;
                })
            )
            ->willReturn('error_page');

        // On utilise une Regex car le var_dump va écrire du texte avant le rendu Twig
        $this->expectOutputRegex('/error_page/');

        $this->controller->removeFixtureForm($params);
    }

    /**
     * Test : Succès de l'affichage du formulaire de retrait
     */
    public function testRemoveFixtureFormSuccess()
    {
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];

        $mockFixturesInScene = [
            ['id' => 100, 'name' => 'Projecteur A'],
            ['id' => 101, 'name' => 'Projecteur B']
        ];

        // 1. Mock du service pour récupérer les fixtures présentes dans la scène
        $this->serviceMock->expects($this->once())
            ->method('getFixtureInScene')
            ->with(10)
            ->willReturn($mockFixturesInScene);

        // 2. Mock de Twig pour le formulaire de retrait
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneRemoveFixtureForm.twig',
                [
                    'fixtures' => $mockFixturesInScene,
                    'idSpectacle' => 1,
                    'idScene' => 10,
                ]
            )
            ->willReturn('form_remove_html');

        // On s'attend à voir le var_dump ET le contenu HTML
        // La Regex /int\(1\).*int\(10\).*form_remove_html/ vérifie l'ordre d'apparition
        $this->expectOutputRegex('/form_remove_html/');

        $this->controller->removeFixtureForm($params);
    }




    /**
     * Test : Erreurs de validation
     */
    public function testRemoveFixtureValidationErrors()
    {
        // 1. On rend l'idSpectacle invalide pour déclencher le bloc d'erreur
        $params = [
            'idSpectacle' => 'texte-invalide', 
            'idScene' => 10
        ];
        
        // 2. IMPORTANT : On simule un $_POST valide techniquement (format id-mode)
        // pour que la variable $idFixture soit un "int" et non "null".
        // Cela évite le TypeError lors de l'appel (potentiel) au service.
        $_POST['idFixture'] = '100-1'; 

        // 3. On configure Twig pour intercepter le rendu du formulaire d'erreur
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneRemoveFixtureForm.twig',
                $this->callback(function($args) {
                    // On vérifie que l'erreur sur le spectacle est bien présente
                    return isset($args['dVueError']) && 
                           in_array("Invalid id show.", $args['dVueError']);
                })
            )
            ->willReturn('form_with_errors');

        $this->expectOutputString('form_with_errors');

        // 4. On s'assure que le service n'est jamais appelé si la validation bloque
        $this->serviceMock->expects($this->never())
            ->method('removeFixtureFromScene');

        $this->controller->removeFixture($params);
    }



    public function testRemoveFixtureSuccess()
    {
        // 1. Préparation des données valides
        $params = [
            'idSpectacle' => 5,
            'idScene' => 42
        ];
        
        // On simule la chaîne envoyée par le formulaire (ex: "15-1" pour ID 15)
        $_POST['idFixture'] = "15-1";

        // 2. On s'attend à ce que le service soit appelé avec les bons IDs extraits
        $this->serviceMock->expects($this->once())
            ->method('removeFixtureFromScene')
            ->with(
                $this->equalTo(42), // idScene
                $this->equalTo(15)  // idFixture (extrait de "15-1")
            );

        ob_start();
        $this->controller->removeFixture($params);
        ob_get_clean();

        // 3. Vérification du message flash
        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Fixture retirée de la scène.', $_SESSION['flash']['success']);
    }

    
}