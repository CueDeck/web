<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;

class AuthController {

    private IService $service;
    private const string INVALID_PWD = "Invalid password.";
    public function __construct() {
        $this->service = new ServiceSql();
    }

    public function goToHome(){
        global $twig;
        echo $twig->render('Home.twig');
    }

    public function goToUserHome(){
        header('Location:' . $GLOBALS['path']. '/user/fixture/showPaginated');
        exit();

    }

    public function signInForm() {
        global $twig;

        echo $twig->render('SignInForm.twig');
    }

    public function signIn(array $params) {
        global $twig;
        $dVueError = [];

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $email = $_POST['email'] ?? '';

        if (!Validation::valType($username, 'string')) {$dVueError[] = "Invalid username.";}
        if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
        if (!Validation::valType($email, 'email')) {$dVueError[] = "Invalid email.";}

        if (!empty($dVueError)) {
            echo $twig->render('SignInForm.twig', [
                'errors' => $dVueError,
                'username' => $username,
                'email' => $email
            ]);
            return;
        }
        if (!$this->service->register($username, $password, $email))
        {
            echo $twig->render('SignInForm.twig', [
                'errors' => ["Username or email already exists."],
                'username' => $username,
                'email' => $email
            ]);
            return;
        }
        $this->logInForm();
    }

    public function logInForm()
    {
        global $twig;

        echo $twig->render('LogInForm.twig');
    }

    public function logIn(array $params)
    {
        global $twig;
        $dVueError = [];

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (Validation::valType($username, 'string') && !Validation::valType($username, 'email'))
        {
            if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
            if (!empty($dVueError)) {
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
                return;
            }
            if ($this->service->logInByUsername($username, $password)) {
                if ($_SESSION['role'] === 'admin') {
                    throw new \Exception("Not implemented yet.");
                } else {
                    $this->goToUserHome();
                    return;
                }
            } else {
                $dVueError[] = "Invalid email/username or password.";
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
            }
        } else if (Validation::valType($username, 'email')) {
            if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
            if (!empty($dVueError)) {
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
                return;
            }
            if ($this->service->logInByEmail($username, $password)) {
                if ($_SESSION['role'] === 'admin') {
                    throw new \Exception("Not implemented yet.");
                } else {
                    $this->goToUserHome();
                    return;
                }
            } else {
                $dVueError[] = "Invalid email/username or password.";
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
            }
        } else {
            $dVueError[] = "Invalid email/username format.";
            echo $twig->render('LogInForm.twig', [
                'errors' => $dVueError,
                'username' => $username
            ]);
        }
    }

    public function logout() 
    {
        $this->service->logout();
        $this->goToHome();
    }
}