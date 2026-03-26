<?php

use PHPUnit\Framework\TestCase;
use controllers\AuthController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;

// class AuthControllerTest extends TestCase
// {
//     public function testGoToHomeRendersTwig()
//     {
//         global $twig;

//         $twigMock = $this->createMock(Environment::class);
//         $twigMock->expects($this->once())
//             ->method('render')
//             ->with('Home.twig')
//             ->willReturn('HTML_HOME');

//         $twig = $twigMock;

//         $controller = new AuthController();

//         ob_start();
//         $controller->goToHome();
//         $output = ob_get_clean();

//         $this->assertEquals('HTML_HOME', $output);
//     }


//     public function testSignInFormRendersTemplate()
//     {
//         $twigMock = $this->createMock(Environment::class);
        
//         $twigMock->expects($this->once())
//                 ->method('render')
//                 ->with('SignInForm.twig')
//                 ->willReturn('HTML_FORM');

//         $GLOBALS['twig'] = $twigMock;

//         $controller = new AuthController();

//         ob_start();
//         $controller->signInForm();
//         $output = ob_get_clean();

//         $this->assertEquals('HTML_FORM', $output);
//     }

//     public function testSignInValidationErrors()
//     {
//         $twigMock = $this->createMock(Environment::class);
//         $twigMock->expects($this->once())
//                 ->method('render')
//                 ->with('SignInForm.twig', $this->callback(function($params) {
//                     return isset($params['errors']) 
//                             && in_array("Invalid username.", $params['errors'])
//                             && $params['username'] === 123; 
//                 }))
//                 ->willReturn('HTML_FORM');

//         $GLOBALS['twig'] = $twigMock;

//         $_POST = ['username' => 123, 'password' => '', 'email' => 'invalid'];

//         $controller = new AuthController();

//         ob_start();
//         $controller->signIn();
//         $output = ob_get_clean();

//         $this->assertEquals('HTML_FORM', $output);
//     }


//     public function testSignInServiceFails()
//     {
//         $twigMock = $this->createMock(Environment::class);
//         $twigMock->expects($this->once())
//                 ->method('render')
//                 ->with('SignInForm.twig', $this->callback(function($params) {
//                     return isset($params['errors']) && in_array("Username or email already exists.", $params['errors']);
//                 }))
//                 ->willReturn('HTML_FORM');

//         $GLOBALS['twig'] = $twigMock;

//         $_POST = ['username' => 'user', 'password' => 'pass', 'email' => 'user@example.com'];

//         $serviceMock = $this->createMock(IService::class);
//         $serviceMock->method('register')->willReturn(false);

//         $controller = new AuthController();
//         $refService = new \ReflectionProperty($controller, 'service');
//         $refService->setValue($controller, $serviceMock);

//         ob_start();
//         $controller->signIn();
//         $output = ob_get_clean();

//         $this->assertEquals('HTML_FORM', $output);
//     }


//    public function testLogInFormRendersTwig()
//     {
//         global $twig;

//         $mockTwig = $this->createMock(Environment::class);
//         $mockTwig->expects($this->once())
//             ->method('render')
//             ->with('LogInForm.twig')
//             ->willReturn('HTML_FORM');

//         $twig = $mockTwig; 

//         $controller = new AuthController();

//         ob_start();
//         $controller->logInForm();
//         $output = ob_get_clean();

//         $this->assertEquals('HTML_FORM', $output);
//     }

    
//     public function testLogoutCallsServiceAndRedirects()
// {
//     // Création d'un mock du service
//     $mockService = $this->createMock(\services\IService::class);
//     $mockService->expects($this->once())
//                 ->method('logout');

//     // Création d'un vrai controller (pas de mock complet)
//     $controller = new \controllers\AuthController();

//     // Injection du service mocké via Reflection
//     $reflection = new \ReflectionClass($controller);
//     $prop = $reflection->getProperty('service');
//     $prop->setAccessible(true);
//     $prop->setValue($controller, $mockService);

//     // Override temporaire de goToHome pour éviter le header/exit
//     $controller = new class($controller) extends \controllers\AuthController {
//         public $goToHomeCalled = false;
//         public function goToHome()
//         {
//             $this->goToHomeCalled = true;
//         }
//     };

//     // Réinjecter le service dans cette instance anonyme
//     $reflection = new \ReflectionClass($controller);
//     $prop = $reflection->getParentClass()->getProperty('service');
//     $prop->setAccessible(true);
//     $prop->setValue($controller, $mockService);

//     // Appel de la méthode
//     $controller->logout();

//     // Vérification que goToHome() a été appelée
//     $this->assertTrue($controller->goToHomeCalled);
// }
// }


class AuthControllerTest extends TestCase
{
    private $twigMock;
    private $serviceMock;
    private $controller;

    protected function setUp(): void
    {
        // 1. Mock de Twig
        $this->twigMock = $this->getMockBuilder(\Twig\Environment::class)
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