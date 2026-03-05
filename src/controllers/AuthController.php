<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceApi;
use services\ServiceSql;

class AuthController
{

    private IService $service;
    private const INVALID_PWD = "Invalid password.";
    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function goToHome()
    {
        global $twig;
        echo $twig->render('Home.twig');
    }

    public function goToUserHome()
    {
        //echo "<script>window.location.href='". $GLOBALS['path'] ."/user/fixture/showPaginated';</script>";
        header('Location: ' . $GLOBALS['path'] . '/user/fixture/showPaginated');
        exit();
    }

    public function signInForm()
    {
        global $twig;

        echo $twig->render('SignInForm.twig');
    }

    public function signIn()
    {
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
                'errors' => $dVueError, 'username' => $username, 'email' => $email
            ]);
            return;
        }
        if (!$this->service->register($username, $password, $email)) {
            echo $twig->render('SignInForm.twig', [
                'errors' => ["Username or email already exists."], 'username' => $username, 'email' => $email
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

    public function logIn()
    {
        global $twig;
        $dVueError = [];

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (Validation::valType($username, 'string') && !Validation::valType($username, 'email')) {
            $this->logInByUsername($username, $password);
        } else if (Validation::valType($username, 'email')) {
            $this->logInByEmail($username, $password);
        } else {
            $dVueError[] = "Invalid email/username format.";
            echo $twig->render('LogInForm.twig', [
                'errors' => $dVueError, 'username' => $username
            ]);
        }
    }

    private function logInByUsername(string $username, string $password): void
    {
        global $twig;
        $dVueError = [];

        if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
        if (!empty($dVueError) || !$this->service->logInByUsername($username, $password)) {
            $dVueError[] = "Invalid username or password.";
            echo $twig->render('LogInForm.twig', [
                'errors' => $dVueError, 'username' => $username
            ]);
            return;
        }
        $this->goToUserHome();
    }

    private function logInByEmail(string $email, string $password): void
    {
        global $twig;
        $dVueError = [];

        if (!Validation::valType($password, 'string')) {$dVueError[] = self::INVALID_PWD;}
        if (!empty($dVueError) || !$this->service->logInByEmail($email, $password)) {
            $dVueError[] = "Invalid email or password.";
            echo $twig->render('LogInForm.twig', [
                'errors' => $dVueError, 'username' => $email
            ]);
            return;
        }
        $this->goToUserHome();
    }


    public function updateHost(): void
    {
        $newHost = trim($_POST['host'] ?? '');
        $dVueError = [];

        $isIp = filter_var($newHost, FILTER_VALIDATE_IP) !== false;
        $isHostname = filter_var($newHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;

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

        echo json_encode(['ok' => true, 'host' => $newHost]);
    }

    public function logout()
    {
        $this->service->logout();
        $this->goToHome();
    }
}
