<?php

use PHPUnit\Framework\TestCase;
use controllers\FrontController;

// On suppose que les classes nécessaires sont chargées via autoloader
class FrontControllerTest extends TestCase
{
    private $twigMock;

    protected function setUp(): void
    {
        $GLOBALS['path'] = '/test-prefix';
        // On initialise la session avant tout
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['id'] = 42; 

        $this->twigMock = $this->getMockBuilder(\Twig\Environment::class)
                               ->disableOriginalConstructor()
                               ->getMock();
        $GLOBALS['twig'] = $this->twigMock;

        // Mock de la sortie pour éviter les erreurs de headers/echo
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/test-prefix/index.php';
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState enabled
     */
    public function testConstructorInitializesCorrectly()
    {
        // On s'assure que Twig reçoit bien les deux appels
        // 1. 'path'
        // 2. 'userId' (car $_SESSION['id'] est défini dans setUp)
        $this->twigMock->expects($this->exactly(2))
            ->method('addGlobal')
            ->willReturnCallback(function ($name, $value) {
                if ($name === 'path') {
                    $this->assertEquals('/test-prefix', $value);
                }
                if ($name === 'userId') {
                    $this->assertEquals(42, $value);
                }
            });

        // On mock render pour que matching() ne plante pas le test
        $this->twigMock->method('render')->willReturn('html');

        new FrontController();
    }

    /**
     * @runInSeparateProcess
     */
    public function testMatchingReturns404WhenNoRouteMatches()
    {
        // On s'assure que l'URI ne matchera rien
        $_SERVER['REQUEST_URI'] = '/route-qui-n-existe-pas';

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('Error.twig'),
                $this->callback(function($settings) {
                    return isset($settings['dVueError']) && $settings['dVueError'][0] === 'Erreur 404';
                })
            )
            ->willReturn('HTML_404');

        $this->expectOutputString('HTML_404');

        new FrontController();
    }

    /**
     * Teste la gestion d'une action inexistante dans un contrôleur
     * @runInSeparateProcess
     */
    public function testMatchingReturnsErrorForInvalidAction()
    {
        // On simule un match réussi vers un contrôleur de test
        // Mais avec une action qui n'existe pas
        $fc = $this->getMockBuilder(FrontController::class)
                   ->disableOriginalConstructor()
                   ->onlyMethods(['setRoutes']) // On ne mocke pas matching
                   ->getMock();

        $fc->router = $this->createMock(\AltoRouter::class);
        $fc->router->method('match')->willReturn([
            'target' => 'AuthController',
            'params' => ['action' => 'actionInexistante']
        ]);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('Error.twig', ['dVueError' => ['Mauvaise action']])
            ->willReturn('HTML_WRONG_ACTION');

        $this->expectOutputString('HTML_WRONG_ACTION');

        $fc->matching();
    }

    /**
     * @runInSeparateProcess
     */
    public function testSetRoutesConfiguresRouter()
    {
        // On définit un path qui ne déclenche pas le if du constructeur pour setBasePath
        $GLOBALS['path'] = '/standard-path';
        
        // Mock de render pour éviter les erreurs lors de l'appel automatique de matching()
        $this->twigMock->method('render')->willReturn('html');

        $fc = new FrontController();
        $routes = $fc->router->getRoutes();

        $this->assertNotEmpty($routes);

        $found = false;
        foreach ($routes as $route) {
            // INDEX 2 est le 'target' dans AltoRouter (votre 'AuthController')
            if ($route[2] === 'AuthController') {
                $found = true;
                break;
            }
        }

        $this->assertTrue($found, "La route AuthController n'a pas été trouvée à l'index [2] du routeur.");
    }
}