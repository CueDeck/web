<?php

use PHPUnit\Framework\TestCase;
use controllers\AuthController;
use services\IService;
use services\ServiceApi;
use Twig\Environment;

class AuthControllerTest extends TestCase
{
    public function testGoToHomeRendersTwig()
    {
        global $twig;

        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
            ->method('render')
            ->with('Home.twig')
            ->willReturn('HTML_HOME');

        $twig = $twigMock;

        $controller = new AuthController();

        ob_start();
        $controller->goToHome();
        $output = ob_get_clean();

        $this->assertEquals('HTML_HOME', $output);
    }


    public function testSignInFormRendersTemplate()
    {
        $twigMock = $this->createMock(Environment::class);
        
        $twigMock->expects($this->once())
                ->method('render')
                ->with('SignInForm.twig')
                ->willReturn('HTML_FORM');

        $GLOBALS['twig'] = $twigMock;

        $controller = new AuthController();

        ob_start();
        $controller->signInForm();
        $output = ob_get_clean();

        $this->assertEquals('HTML_FORM', $output);
    }

    public function testSignInValidationErrors()
    {
        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
                ->method('render')
                ->with('SignInForm.twig', $this->callback(function($params) {
                    return isset($params['errors']) 
                            && in_array("Invalid username.", $params['errors'])
                            && $params['username'] === 123; 
                }))
                ->willReturn('HTML_FORM');

        $GLOBALS['twig'] = $twigMock;

        $_POST = ['username' => 123, 'password' => '', 'email' => 'invalid'];

        $controller = new AuthController();

        ob_start();
        $controller->signIn();
        $output = ob_get_clean();

        $this->assertEquals('HTML_FORM', $output);
    }


    public function testSignInServiceFails()
    {
        $twigMock = $this->createMock(Environment::class);
        $twigMock->expects($this->once())
                ->method('render')
                ->with('SignInForm.twig', $this->callback(function($params) {
                    return isset($params['errors']) && in_array("Username or email already exists.", $params['errors']);
                }))
                ->willReturn('HTML_FORM');

        $GLOBALS['twig'] = $twigMock;

        $_POST = ['username' => 'user', 'password' => 'pass', 'email' => 'user@example.com'];

        $serviceMock = $this->createMock(IService::class);
        $serviceMock->method('register')->willReturn(false);

        $controller = new AuthController();
        $refService = new \ReflectionProperty($controller, 'service');
        $refService->setValue($controller, $serviceMock);

        ob_start();
        $controller->signIn();
        $output = ob_get_clean();

        $this->assertEquals('HTML_FORM', $output);
    }


   public function testLogInFormRendersTwig()
    {
        global $twig;

        $mockTwig = $this->createMock(Environment::class);
        $mockTwig->expects($this->once())
            ->method('render')
            ->with('LogInForm.twig')
            ->willReturn('HTML_FORM');

        $twig = $mockTwig; 

        $controller = new AuthController();

        ob_start();
        $controller->logInForm();
        $output = ob_get_clean();

        $this->assertEquals('HTML_FORM', $output);
    }

    
}