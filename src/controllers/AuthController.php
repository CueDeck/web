<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceApi;
use services\ServiceSql;

class AuthController {

    private IService $service;
    private const string INVALID_PWD = "Invalid password.";
    public function __construct() {
        $this->service = new ServiceSql();
        //$this->service = new ServiceApi();
    }

    public function goToHome(){
        global $twig;
        echo $twig->render('Home.twig');
    }

    public function goToUserHome(){
        echo "<script>window.location.href='". $GLOBALS['path'] ."/user/fixture/showPaginated';</script>";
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
            if (!$this->service->logInByUsername($username, $password))
            {
                $dVueError[] = "Invalid email/username or password.";
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
                return;
            }
            $this->goToUserHome();
        } else if (Validation::valType($username, 'email')) {
            if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
            if (!empty($dVueError)) {
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
                return;
            }
            if (!$this->service->logInByEmail($username, $password)) {
                $dVueError[] = "Invalid email/username or password.";
                echo $twig->render('LogInForm.twig', [
                    'errors' => $dVueError,
                    'username' => $username
                ]);
                return;
            }
            $this->goToUserHome();
        } else {
            $dVueError[] = "Invalid email/username format.";
            echo $twig->render('LogInForm.twig', [
                'errors' => $dVueError,
                'username' => $username
            ]);
        }
    }

    public function updateHost(): void
    {
        $newHost = trim($_POST['host'] ?? '');
        $dVueError = [];

        $isIp = filter_var($newHost, FILTER_VALIDATE_IP) !== false;
        $hostnameRegex = '/^(?=.{1,253}$)(?:(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)\.)*(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)$/';
        $isHostname = preg_match($hostnameRegex, $newHost) === 1;

        if (empty($newHost) || (!$isIp && !$isHostname)) {
            $dVueError[] = 'Adresse Art-Net invalide. Utilisez une IP ou un nom d\'hôte.';
        }

        header('Content-Type: application/json');

        if (!empty($dVueError)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $dVueError[0]]);
            return;
        }

        $_SESSION['host'] = $newHost;
        $GLOBALS['host'] = $newHost;

        echo json_encode(['ok' => true, 'host' => $newHost]);
    }

    public function logout() 
    {
        $this->service->logout();
        $this->goToHome();
    }
}