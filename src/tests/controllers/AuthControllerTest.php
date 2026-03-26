<?php

use PHPUnit\Framework\TestCase;
use controllers\AuthController;
use services\IService;
use Twig\Environment;

class AuthControllerTest extends TestCase
{
    private $twigMock;
    private $serviceMock;
    private $controller;

    protected function setUp(): void
    {
        // 1. Mock de Twig
        $this->twigMock = $this->getMockBuilder(Environment::class)
                               ->disableOriginalConstructor()
                               ->getMock();
        $GLOBALS['twig'] = $this->twigMock;
        $GLOBALS['path'] = '/projet';

        // 2. Mock du Service
        $this->serviceMock = $this->createMock(IService::class);

        // 3. Instanciation du contrôleur
        $this->controller = new AuthController();

        // 4. Injection du Mock dans la propriété privée 'service' via Réflexion
        $reflection = new \ReflectionClass(AuthController::class);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);

        // Reset des superglobales
        $_POST = [];
        $_SESSION = [];
    }

    /**
     * Teste l'affichage de la home
     */
    public function testGoToHomeRendersHomeTemplate()
    {
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('Home.twig')
            ->willReturn('CONTENU_HOME');

        $this->expectOutputString('CONTENU_HOME');
        $this->controller->goToHome();
    }

    /**
     * Teste le formulaire d'inscription
     */
    public function testSignInFormRendersTemplate()
    {
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('SignInForm.twig')
            ->willReturn('FORM_SIGNIN');

        $this->expectOutputString('FORM_SIGNIN');
        $this->controller->signInForm();
    }

    /**
     * Teste l'inscription avec des données invalides
     */
    public function testSignInWithInvalidDataShowsErrors()
    {
        $_POST['username'] = ''; // Invalide
        $_POST['password'] = '123';
        $_POST['email'] = 'pas-un-email';

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('SignInForm.twig', $this->callback(function($args) {
                return count($args['errors']) > 0;
            }))
            ->willReturn('FORM_WITH_ERRORS');

        $this->expectOutputString('FORM_WITH_ERRORS');
        $this->controller->signIn();
    }

    

    

    /**
     * Teste la connexion par Email avec mot de passe invalide
     */
    public function testLogInByEmailFailure()
    {
        $_POST['username'] = 'test@test.com'; // Format email
        $_POST['password'] = 'wrong';

        $this->serviceMock->expects($this->once())
            ->method('logInByEmail')
            ->willReturn(false);

        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('LogInForm.twig', $this->callback(function($args) {
                return in_array("Invalid email or password.", $args['errors']);
            }));

        $this->controller->logIn();
    }

    /**
     * Teste le logout
     */
    public function testLogoutCallsServiceAndRedirects()
    {
        $this->serviceMock->expects($this->once())->method('logout');
        $this->twigMock->method('render')->willReturn('HOME');

        $this->expectOutputString('HOME');
        $this->controller->logout();
    }
}