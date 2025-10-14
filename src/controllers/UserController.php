<?php
namespace controller;

use models\UserModel;
use config\Validate;

/**
 * Class UserController
 * @author Inès Delinac
 *
 * This class handles user-related actions such as sign-in, login, ...
 */
class UserController
{
    public function __construct() {
        global $twig;
        session_start();

        $dVueError = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch ($action) {
                case null:
                    $this->goToHome();
                    break;
                case 'goToSignin':
                    $this->goToSignIn();
                    break;
                case 'goToLogin':
                    $this->goToLogin();
                    break;
                case 'signin':
                    $this->signIn();
                    break;
                case 'login':
                    $this->login();
                    break;
                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            }
        } catch (\PDOException $e){
            $dVueError[] = $e->getMessage();
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        } catch (\Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
        exit(0);
    }

    /**
     * This function renders the Sign_In.html view.
     * It is used to show the sign-in form to the user.
     */
    public function goToSignIn(){
        global $twig;
        echo $twig->render('Sign_In.html', []);
    }
    
    /**
     * This function renders the Log_In.html view.
     * It is used to show the login form to the user.
     */
    public function goToLogin(){
        global $twig;
        echo $twig->render('Log_In.html', []);
    }

    /**
     * Renders the Home.html view.
     * This function is used to show the home page to the user.
     */
    public function goToHome(){
        global $twig;
        echo $twig->render('Home.html', []);
    }

    public function goToDevice(){
        global $twig;
        echo $twig->render('Device.html', []);
    }

    public function signIn(): void {
        global $twig;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['email']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $password = $_POST['password'];

            Validate::sanitize($username, 'string');
            Validate::sanitize($email, 'email');
            Validate::sanitize($password, 'string');

            

            $userModel = new UserModel();
            //verification if the username or the email already exist
            if ($userModel->getUserByUsername($username) || $userModel->getUserByEmail($email)) {
                    $dVueError[] = 'Username or email already exists';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                    exit();
            }

            $success = $userModel->register($username, $email, $password);

            if ($success) {
                $this->goToLogin();
                exit();
            } else {
                $dVueError[] = 'Registration failed. Email may already be in use.';
                echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            }
        } else {
            $dVueError[] = 'Please fill in all fields';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
    }

    /**
     * This function is used to log a user in.
     * It takes the username and password from the login form and checks if they are correct.
     * If they are, it logs the user in and redirects them to the home page.
     * If they are not, it displays an error message.
     */
    public function login(): void {
        global $twig;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $password = $_POST['password'];

            if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
                $userModel = new UserModel();
                $success = $userModel->loginByEmail($username, $password);

                Validate::sanitize($username, 'email');
                Validate::sanitize($password, 'string');

                if ($success) {
                    $user = $userModel->getUserByEmail($username)[0];
                    $_SESSION['user'] = $user;
                    $this->goToLogin();
                    exit();
                } else {
                    $dVueError[] = 'Invalid email or password';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                }
            } else {
                $userModel = new UserModel();
                $success = $userModel->loginByUsername($username, $password);

                Validate::sanitize($username, 'string');
                Validate::sanitize($password, 'string');

                if ($success) {
                    $user = $userModel->getUserByUsername($username)[0];
                    $_SESSION['user'] = $user;
                    $this->goToLogin();
                    exit();
                } else {
                    $dVueError[] = 'Invalid username or password';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                }
            }
        } else {
            $dVueError[] = 'Please enter both username or email and password';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
    }


}