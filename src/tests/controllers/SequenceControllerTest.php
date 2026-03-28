<?php

use PHPUnit\Framework\TestCase;
use controllers\SequenceController;
use services\IService;
use Twig\Environment;






class SequenceControllerTest extends TestCase {
    private $serviceMock;
    private $twigMock;
    private $controller;

    protected function setUp(): void {
        $this->serviceMock = $this->createMock(IService::class);
        $this->twigMock = $this->getMockBuilder(Environment::class)
                               ->disableOriginalConstructor()
                               ->getMock();

        $this->controller = new SequenceController();

        global $twig;
        $twig = $this->twigMock;
        
        $reflection = new \ReflectionClass($this->controller);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);

        $_SESSION = [];
    }

    public function testShowPaginatedSequenceWithInvalidId() {
        $params = ['idSpectacle' => 'invalid'];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('spectacle/SpectaclesList.twig', $this->anything());

        $this->controller->showPaginatedSequence($params);
    }

    public function testShowPaginatedSequenceSuccess()
    {
        $params = ['idSpectacle' => 42, 'page' => 2];
        $mockSequences = [['id' => 1, 'name' => 'Sequence 1']];
        $totalCount = 25;

        $this->serviceMock->expects($this->once())
            ->method('getSequencesPaginated')
            ->with(42, 10, 10)
            ->willReturn($mockSequences);

        $this->serviceMock->expects($this->once())
            ->method('getCountSequences')
            ->with(42)
            ->willReturn($totalCount);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceList.twig',
                [
                    'sequences' => $mockSequences,
                    'idSpectacle' => 42,
                    'currentPage' => 2,
                    'totalPages' => 3.0,
                    'flash' => []
                ]
            )
            ->willReturn('html_list_content');

        $this->expectOutputString('html_list_content');

        $this->controller->showPaginatedSequence($params);
    }

    public function testShowPaginatedSequenceWithFlashMessages()
    {
        $_SESSION['flash'] = ['success' => 'Séquence ajoutée !'];
        $params = ['idSpectacle' => 10];

        $this->serviceMock->method('getSequencesPaginated')->willReturn([]);
        $this->serviceMock->method('getCountSequences')->willReturn(0);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->anything(),
                $this->callback(function($args) {
                    return $args['flash'] === ['success' => 'Séquence ajoutée !'];
                })
            );

        $this->controller->showPaginatedSequence($params);

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }




    
    public function testAddSequenceFormSuccess()
    {
        $idSpectacle = 42;
        $params = ['idSpectacle' => $idSpectacle];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddForm.twig',
                ['idSpectacle' => $idSpectacle]
            );

        $this->controller->addSequenceForm($params);
    }

    
    public function testAddSequenceFormInvalidId()
    {
        $params = ['idSpectacle' => 'not-an-int'];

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

    
    public function testAddSequenceFormMissingId()
    {
        $params = []; 

        
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddForm.twig', 
                ['idSpectacle' => null]
            );

        $this->controller->addSequenceForm($params);
    }



    
    public function testAddSequenceValidationError() {
        $_POST['name'] = null;
        $params = ['idSpectacle' => 1];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('sequence/SequenceAddForm.twig', $this->callback(function($args) {
                return in_array('Nom de sequence invalide.', $args['dVueError']);
            }));

        $this->serviceMock->expects($this->never())->method('postSequence');

        $this->controller->addSequence($params);
    }


    public function testAddSequenceSuccess()
    {
        $idSpectacle = 42;
        $name = "Ma nouvelle séquence";
        $date = date('Y-m-d');
        
        $_POST['name'] = $name;
        $params = ['idSpectacle' => $idSpectacle];
        $GLOBALS['path'] = '/my-app';

        $this->serviceMock->expects($this->once())
            ->method('postSequence')
            ->with(
                $idSpectacle,
                [
                    'name' => $name,
                    'dateCreation' => $date,
                    'dateLastModif' => $date,
                ]
            );

        
        $this->controller->addSequence($params);
        

        $this->assertEquals(['success' => 'Sequence ajoutée.'], $_SESSION['flash']);
    }



    
    public function testDeleteSequenceSuccess()
    {
        $idSpectacle = 10;
        $idSequence = 5;
        $params = [
            'idSpectacle' => $idSpectacle,
            'idSequence' => $idSequence
        ];
        $GLOBALS['path'] = '/app';

        $this->serviceMock->expects($this->once())
            ->method('deleteSequence')
            ->with($idSequence);

        
        $this->controller->deleteSequence($params);
        

        $this->assertEquals(['success' => 'Sequence supprimée.'], $_SESSION['flash']);
    }

    public function testDeleteSequenceWithInvalidIdDoesNotCallService()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 'invalid-id' 
        ];

        $this->serviceMock->expects($this->never())
            ->method('deleteSequence');

        try {
            $this->controller->deleteSequence($params);
        } catch (\Exception $e) {}

        $this->assertEquals(['success' => 'Sequence supprimée.'], $_SESSION['flash']);
    }

     

    
    public function testUpdateSequenceFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5
        ];

        $mockSequence = ['id' => 5, 'name' => 'Séquence Test'];

        $this->serviceMock->expects($this->once())
            ->method('getSequenceById')
            ->with(5)
            ->willReturn($mockSequence);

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

    
    public function testUpdateSequenceFormInvalidId()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 'invalid-string'
        ];

        $this->serviceMock->expects($this->never())->method('getSequenceById');

        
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



    
    public function testUpdateSequenceValidationError()
    {
        $_POST['id'] = 123;
        $_POST['name'] = null;
        $params = ['idSpectacle' => 42];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceUpdateForm.twig',
                [
                    'dVueError' => ['Nom de sequence invalide.'],
                    'idSpectacle' => 42,
                ]
            )
            ->willReturn('update_form_error');

        $this->expectOutputString('update_form_error');

        $this->controller->updateSequence($params);
    }

    public function testUpdateSequenceSuccess()
    {
        $idSpectacle = 42;
        $idSequence = 123;
        $newName = "Séquence Mise à Jour";
        $today = date('Y-m-d');

        $_POST['id'] = $idSequence;
        $_POST['name'] = $newName;
        $params = ['idSpectacle' => $idSpectacle];
        $GLOBALS['path'] = '/app';

        $this->serviceMock->expects($this->once())
            ->method('putSequence')
            ->with(
                $idSequence,
                [
                    'name' => $newName, 
                    'dateLastModif' => $today
                ]
            );

        
        $this->controller->updateSequence($params);
        

        $this->assertEquals(['success' => 'Sequence modifiée.'], $_SESSION['flash']);
    }



    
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

        $_SESSION['flash'] = ['info' => 'Bienvenue sur le détail'];

        $this->serviceMock->expects($this->once())
            ->method('getScenesBySequence')
            ->with(5)
            ->willReturn($mockScenes);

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

        $this->assertArrayNotHasKey('flash', $_SESSION);
    }

    
    public function testShowDetailSequenceInvalidId()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 'non-entier'
        ];

        $this->serviceMock->expects($this->never())->method('getScenesBySequence');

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



    
    public function testAddSceneFormSuccess()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5,
            'place' => 1
        ];

        $mockScenes = [['id' => 101, 'title' => 'Scène A']];

        $this->serviceMock->expects($this->once())
            ->method('getScenesPaginated')
            ->with(10, 0, 1000)
            ->willReturn($mockScenes);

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

    
    public function testAddSceneFormInvalidParams()
    {
        $params = [
            'idSpectacle' => 10,
            'idSequence' => 5,
            'place' => 'string-invalide'
        ];

        $this->serviceMock->expects($this->never())->method('getScenesPaginated');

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

    
    public function testAddSceneFormMissingParams()
    {
        $params = ['idSpectacle' => 10]; 

        $this->serviceMock->method('getScenesPaginated')->willReturn([]);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'sequence/SequenceAddSceneForm.twig',
                $this->callback(function($args) {
                    return $args['idSequence'] === null && $args['place'] === null;
                })
            );

        $this->controller->addSceneForm($params);
    }



   
    public function testAddSceneInvalidSequenceIdCallsShowPaginated()
    {
        $params = [
            'idSpectacle' => 1,
            'idSequence' => 'not-an-int'
        ];

        $this->serviceMock->method('getSequencesPaginated')->willReturn([]);
        $this->serviceMock->method('getCountSequences')->willReturn(0);
        
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('sequence/SequenceList.twig', $this->anything())
            ->willReturn('output_from_show_paginated');

        $this->expectOutputString('output_from_show_paginated');

        $this->controller->addScene($params);
    }

    public function testAddSceneValidationErrors()
    {
        $_POST = []; 
        $params = ['idSpectacle' => 1, 'idSequence' => 10];
        
        $_POST['idScene'] = 'invalid_string'; 
        $_POST['place'] = 'not_an_int';

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('Error.twig'),
                $this->callback(function($args) {
                    if (!isset($args['dVueError']) || !is_array($args['dVueError'])) {
                        return false;
                    }
                    
                    $hasIdError = in_array('ID de scène invalide.', $args['dVueError']);
                    $hasPlaceError = in_array('Place invalide.', $args['dVueError']);
                    
                    return $hasIdError && $hasPlaceError;
                })
            )
            ->willReturn('error_page_content');

        $this->expectOutputString('error_page_content');

        $this->controller->addScene($params);
    }

    public function testAddSceneSuccess()
    {
        $params = ['idSpectacle' => 1, 'idSequence' => 10];
        $_POST['idScene'] = 50;
        $_POST['place'] = 1;
        $GLOBALS['path'] = '/app';

        $this->serviceMock->expects($this->once())
            ->method('addSceneToSequence')
            ->with(10, 50, 1);

        try {
            $this->controller->addScene($params);
        } catch (\Exception $e) {}

        $this->assertEquals(['success' => 'Scène ajoutée à la séquence.'], $_SESSION['flash']);
    }




    
    public function testRemoveSceneInvalidSequenceIdCallsShowPaginated()
    {
        $params = [
            'idSpectacle' => 1,
            'idSequence' => 'not-an-int'
        ];

        $this->serviceMock->method('getSequencesPaginated')->willReturn([]);
        $this->serviceMock->method('getCountSequences')->willReturn(0);
        
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('sequence/SequenceList.twig', $this->anything())
            ->willReturn('paginated_view');

        $this->expectOutputString('paginated_view');

        $this->controller->removeScene($params);
    }

    public function testRemoveSceneInvalidSceneId()
    {
        $params = [
            'idSpectacle' => 1,
            'idSequence' => 10,
            'place' => 'invalid-id'
        ];

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                'Error.twig',
                ['dVueError' => ['ID de scène invalide.']]
            )
            ->willReturn('error_view');

        $this->expectOutputString('error_view');

        $this->controller->removeScene($params);
    }

    public function testRemoveSceneSuccess()
    {
        $params = [
            'idSpectacle' => 1,
            'idSequence' => 10,
            'place' => 500
        ];
        $GLOBALS['path'] = '/app';

        $this->serviceMock->expects($this->once())
            ->method('removeSceneFromSequence')
            ->with(500);

        try {
            $this->controller->removeScene($params);
        } catch (\Exception $e) {
        }

        $this->assertEquals(['success' => 'Scène supprimée de la séquence.'], $_SESSION['flash']);
    }
}
