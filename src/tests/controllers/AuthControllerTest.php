<?php

namespace controllers;

function redirect($url) {
    $GLOBALS['redirect_url'] = $url;
}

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

        $this->twigMock = $this->getMockBuilder(Environment::class)
                               ->disableOriginalConstructor()
                               ->getMock();
        $GLOBALS['twig'] = $this->twigMock;
        $GLOBALS['path'] = '/projet';
        $GLOBALS['redirect_to'] = null;

        $this->serviceMock = $this->createMock(IService::class);

        $this->controller = new AuthController();

        $reflection = new \ReflectionClass(AuthController::class);
        $property = $reflection->getProperty('service');
        $property->setAccessible(true);
        $property->setValue($this->controller, $this->serviceMock);

        $_POST = [];
        $_SESSION = [];
    }


    public function testGoToHomeRendersHomeTemplate()
    {
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('Home.twig')
            ->willReturn('CONTENU_HOME');

        $this->expectOutputString('CONTENU_HOME');
        $this->controller->goToHome();
    }


    public function testGoToUserHomeRedirectsToCorrectPath(): void
    {
        $this->controller->goToUserHome();

        $expectedPath = '/projet/user/fixture/showPaginated';
        $this->assertEquals($expectedPath, $GLOBALS['redirect_url']);
    }


    public function testSignInFormRendersTemplate()
    {
        $this->twigMock->expects($this->once())
            ->method('render')
            ->with('SignInForm.twig')
            ->willReturn('FORM_SIGNIN');

        $this->expectOutputString('FORM_SIGNIN');
        $this->controller->signInForm();
    }



    public function testSignInValidationError()
    {
        $_POST['username'] = 'John';
        $_POST['password'] = '123';
        $_POST['email'] = 'pas-un-email';

        $this->twigMock->expects($this->once())
                    ->method('render')
                    ->with('SignInForm.twig', $this->callback(function($args) {
                        return in_array("Invalid email.", $args['errors']);
                    }))
                    ->willReturn('html_content');

        ob_start();
        $this->controller->signIn();
        $output = ob_get_clean();

        $this->assertEquals('html_content', $output);
    }

    public function testSignInServiceReturnsFalse()
    {
        $_POST['username'] = 'ExistingUser';
        $_POST['password'] = 'password123';
        $_POST['email'] = 'test@test.com';

        $this->serviceMock->method('register')->willReturn(false);

        $this->twigMock->expects($this->once())
                    ->method('render')
                    ->with('SignInForm.twig', $this->callback(function($args) {
                        return in_array("Username or email already exists.", $args['errors']);
                    }))
                    ->willReturn('error_page');

        ob_start();
        $this->controller->signIn();
        $output = ob_get_clean();

        $this->assertEquals('error_page', $output);
    }

    
    public function testLogInFormRendersCorrectTemplate(): void
    {
        $this->twigMock->expects($this->once())
                    ->method('render')
                    ->with('LogInForm.twig')
                    ->willReturn('<html>Contenu du formulaire</html>');

        ob_start();
        $this->controller->logInForm();
        $output = ob_get_clean();

        $this->assertEquals('<html>Contenu du formulaire</html>', $output);
    }
    


    public function testLogInSuccessWithUsername()
    {
        $_POST['username'] = 'JohnDoe';
        $_POST['password'] = 'secret123';

        $this->serviceMock->expects($this->once())
                        ->method('logInByUsername') 
                        ->with('JohnDoe', 'secret123')
                        ->willReturn(true);

        $this->controller->logIn();
    }

    public function testLogInSuccessWithEmail()
    {
        $_POST['username'] = 'test@example.com';
        $_POST['password'] = 'password';

        $this->serviceMock->expects($this->once())
                        ->method('loginByEmail')
                        ->with('test@example.com', 'password')
                        ->willReturn(true);

        $this->controller->logIn();
    }

    public function testLogInShowsErrorWhenFormatIsInvalid(): void
    {
        $_POST['username'] = ''; 
        $_POST['password'] = 'some_pass';


        $expectedMessage = 'Invalid email or password.';

        $this->twigMock->expects($this->once())
                    ->method('render')
                    ->with(
                        'LogInForm.twig', 
                        $this->callback(function($args) use ($expectedMessage) {
                            
                            return isset($args['errors']) && 
                                    in_array($expectedMessage, $args['errors']) &&
                                    $args['username'] === '';
                        })
                    )
                    ->willReturn('html_form_with_errors');


        ob_start();
        $this->controller->logIn();
        $output = ob_get_clean();


        $this->assertEquals('html_form_with_errors', $output);
    }


    public function testLogoutCallsServiceAndRedirects()
    {
        $this->serviceMock->expects($this->once())->method('logout');
        $this->twigMock->method('render')->willReturn('HOME');

        $this->expectOutputString('HOME');
        $this->controller->logout();
    }
}