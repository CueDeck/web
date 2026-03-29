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
        $this->serviceMock = $this->createMock(ServiceApi::class);
        
        $this->twigMock = $this->createMock(\Twig\Environment::class);
        $GLOBALS['twig'] = $this->twigMock;

        $this->controller = new SceneController();
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);
        
        $_SESSION = [];
    }

    
    public function testShowPaginatedSceneWithInvalidId()
    {
        $params = ['idSpectacle' => 'not-an-int'];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectaclesList.twig', $this->callback(function($args) {
                return in_array("Invalid id show.", $args['dVueError']);
            }))
            ->willReturn('html_error_content');

        $this->expectOutputString('html_error_content');
        
        $this->controller->showPaginatedScene($params);
    }

    
    public function testShowPaginatedSceneSuccess()
    {
        $params = ['idSpectacle' => 5, 'page' => 2];
        $limit = 10;
        $offset = 10;

        $mockScenes = [['id' => 1, 'name' => 'Scene 1']];
        
        $this->serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(5, $offset, $limit)
            ->willReturn($mockScenes);

        $this->serviceMock->expects($this->once())
            ->method('getCountScenes')
            ->with(5)
            ->willReturn(25);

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

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }


    
    public function testAddSceneFormWithInvalidId()
    {
        $params = ['idSpectacle' => 'abc']; 

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', 
                $this->callback(function($args) {
                    return isset($args['dVueError']) && in_array("Invalid id show.", $args['dVueError']);
                })
            )
            ->willReturn('html_error_page');

        $this->expectOutputString('html_error_page');

        $this->controller->addSceneForm($params);
    }

    
    public function testAddSceneFormSuccess()
    {
        $params = ['idSpectacle' => 42]; // Valide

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



    


    public function testAddSceneValidationFails()
    {
        $params = ['idSpectacle' => 'not-an-int']; 
        $_POST = [
            'name' => '', 
            'time' => '10:00',
            'fadeIn' => 5,
            'fadeOut' => 5,
            'intensity' => 100
        ];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneAddForm.twig'),
                $this->callback(function($settings) {
                    return !empty($settings['dVueError']) && $settings['idSpectacle'] === 'not-an-int';
                })
            )
            ->willReturn('html_content');

        ob_start();
        $this->controller->addScene($params);
        $output = ob_get_clean();

        $this->assertEquals('html_content', $output);
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }

    public function testAddSceneSuccess()
    {
        $params = ['idSpectacle' => 123];
        $_POST = [
            'name' => 'Scène de test',
            'time' => '00:05:00',
            'fadeIn' => 2,
            'fadeOut' => 2,
            'intensity' => 80
        ];

        $this->serviceMock->expects($this->once())
            ->method('postScene')
            ->with(
                $this->equalTo(123),
                $this->callback(function($data) {
                    return $data['name'] === 'Scène de test' && $data['fadeIn'] === 2;
                })
            );

        $this->twigMock->expects($this->never())->method('render');

     
        ob_start();
        $this->controller->addScene($params);
        ob_get_clean();

        $this->assertEquals('Scène ajoutée.', $_SESSION['flash']['success']);
    }

    



    public function testDeleteSceneValidationFails()
    {
        $params = [
            'idSpectacle' => 123,
            'idScene' => 'abc'
        ];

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
        $this->serviceMock->expects($this->never())->method('deleteScene');
    }

    public function testDeleteSceneSuccess()
    {
        $params = [
            'idSpectacle' => 123,
            'idScene' => 45
        ];

        $this->serviceMock->expects($this->once())
            ->method('deleteScene')
            ->with($this->equalTo(45));

        ob_start();
        $this->controller->deleteScene($params);
        ob_get_clean();

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Scène supprimée.', $_SESSION['flash']['success']);
    }

    
    

    
    public function testShowDetailSceneInvalidIds()
    {
        $params = ['idSpectacle' => 'abc', 'idScene' => null];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', 
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) > 0;
                })
            )
            ->willReturn('error_view');

        $this->expectOutputString('error_view');
        $this->controller->showDetailScene($params);
    }

    
    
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

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }




    
    public function testAddFixtureFormValidationErrors()
    {
        $params = [
            'idSpectacle' => 'invalid-id',
            'idScene' => 'invalid-scene'
        ];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', 
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) === 2;
                })
            )
            ->willReturn('error_page_content');

        $this->expectOutputString('error_page_content');

        $this->controller->addFixtureForm($params);
    }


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

        $this->serviceMock->expects($this->once())
            ->method('getFixtureNotInScene')
            ->with(5, 10) 
            ->willReturn($mockFixtures);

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



  



    public function testAddFixtureValidationFails()
    {
        $params = [
            'idSpectacle' => 123,
            'idScene' => 'invalid-id'
        ];
        
        $_POST['idFixture'] = null;

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('scene/SceneAddFixtureForm.twig'),
                $this->callback(function($settings) {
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
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        
        $_POST['idFixture'] = "50-3";

        $this->serviceMock->expects($this->once())
            ->method('postFixtureToScene')
            ->with(
                $this->equalTo(10),
                $this->equalTo(50),
                $this->equalTo(3)
            );

        ob_start();
        $this->controller->addFixture($params);
        ob_get_clean();

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Fixture ajoutée à la scène.', $_SESSION['flash']['success']);
    }





    public function testSaveConfigValidationFails()
    {
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        $_POST['config'] = [];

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
        $this->serviceMock->expects($this->never())->method('updateConfig');
    }

    public function testSaveConfigSuccess()
    {
        $params = [
            'idSpectacle' => 1,
            'idScene' => 10
        ];
        
        $configData = [
            'fixture_1' => ['dimmer' => 255, 'color' => '#FFFFFF'],
            'fixture_2' => ['dimmer' => 128]
        ];
        $_POST['config'] = $configData;

        $this->serviceMock->expects($this->once())
            ->method('updateConfig')
            ->with(
                $this->equalTo(10),
                $this->equalTo($configData)
            );

        ob_start();
        $this->controller->saveConfig($params);
        ob_get_clean();

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Configuration enregistrée.', $_SESSION['flash']['success']);
    }



    
    public function testUpdateSceneFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idScene' => 5
        ];

        $mockOldScene = [
            'id' => 5,
            'name' => 'Ancienne Scène',
            'time' => '00:10:00',
            'intensity' => 100
        ];

       $this->serviceMock->expects($this->once())
            ->method('getSceneById')
            ->with(5)
            ->willReturn($mockOldScene);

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

        $this->expectOutputString('html_form_content');

        $this->controller->updateSceneForm($params);
    }





    public function testUpdateSceneValidationFails()
    {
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

        $this->serviceMock->expects($this->once())
            ->method('updateScene')
            ->with(
                $this->equalTo(42),
                $this->callback(function($data) {
                    return $data['name'] === 'Scène modifiée' && 
                        $data['intensity'] === 50 &&
                        $data['date'] === date('Y-m-d');
                })
            );

        ob_start();
        $this->controller->updateScene($params);
        ob_get_clean();

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Scène modifiée.', $_SESSION['flash']['success']);
    }

    


    
    public function testShowLogRendersTemplateWithCorrectParams()
    {
        $params = [
            'idSpectacle' => 7,
            'idScene' => 101
        ];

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

        $this->expectOutputString('html_log_content');

        $this->controller->showLog($params);
    }


    
    public function testLogCallsShowLogLogic()
    {
        $params = [
            'idSpectacle' => 99,
            'idScene' => 88
        ];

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

        $this->expectOutputString('html_from_log_alias');

        $this->controller->log($params);
    }

    

    
    public function testRemoveFixtureFormValidationErrors()
    {
        $params = [
            'idSpectacle' => 'abc',
            'idScene' => null
        ];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'spectacle/SpectaclesList.twig', // Constante SPECTACLE_LIST_VIEW
                $this->callback(function($args) {
                    return isset($args['dVueError']) && count($args['dVueError']) > 0;
                })
            )
            ->willReturn('error_page');

        $this->expectOutputRegex('/error_page/');

        $this->controller->removeFixtureForm($params);
    }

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

        $this->serviceMock->expects($this->once())
            ->method('getFixtureInScene')
            ->with(10)
            ->willReturn($mockFixturesInScene);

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

        $this->expectOutputRegex('/form_remove_html/');

        $this->controller->removeFixtureForm($params);
    }




    
    public function testRemoveFixtureValidationErrors()
    {
        $params = [
            'idSpectacle' => 'texte-invalide', 
            'idScene' => 10
        ];
        
        $_POST['idFixture'] = '100-1'; 

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'scene/SceneRemoveFixtureForm.twig',
                $this->callback(function($args) {
                    return isset($args['dVueError']) && 
                           in_array("Invalid id show.", $args['dVueError']);
                })
            )
            ->willReturn('form_with_errors');

        $this->expectOutputString('form_with_errors');

        $this->serviceMock->expects($this->never())
            ->method('removeFixtureFromScene');

        $this->controller->removeFixture($params);
    }



    public function testRemoveFixtureSuccess()
    {
        $params = [
            'idSpectacle' => 5,
            'idScene' => 42
        ];
        
        $_POST['idFixture'] = "15-1";

         $this->serviceMock->expects($this->once())
            ->method('removeFixtureFromScene')
            ->with(
                $this->equalTo(42), 
                $this->equalTo(15)
            );

        ob_start();
        $this->controller->removeFixture($params);
        ob_get_clean();

        $this->assertArrayHasKey('flash', $_SESSION);
        $this->assertEquals('Fixture retirée de la scène.', $_SESSION['flash']['success']);
    }

    
}