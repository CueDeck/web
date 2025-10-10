<?php
namespace controller;

use models\UserModel;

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
                case 'signin':
                    $this->goToSignIn();
                case 'login':
                    $this->goTologin();
                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render('er', ['dVueError' => $dVueError]);
            }
        } catch (\PDOException $e){
            $dVueError[] = 'Erreur BDD';
        } catch (\Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('er', ['dVueError' => $dVueError]);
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
    public function goTologin(){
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

    public function signIn(): void {
        global $twig, $path;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['email']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $password = $_POST['password'];

            $userModel = new UserModel();
            $success = $userModel->register($username, $email, $password);

            if ($success) {
                // Registration successful
                header('Location:' . $path . '?action=login');
                exit();
            } else {
                // Registration failed
                $dVueError[] = 'Registration failed. Email may already be in use.';
                echo $twig->render('Sign_In.html', ['dVueError' => $dVueError]);
            }
        } else {
            $dVueError[] = 'Please fill in all fields';
            echo $twig->render('Sign_In.html', ['dVueError' => $dVueError]);
        }
    }

    /**
     * This function is used to log a user in.
     * It takes the username and password from the login form and checks if they are correct.
     * If they are, it logs the user in and redirects them to the home page.
     * If they are not, it displays an error message.
     */
    public function login(): void {
        global $twig, $path;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $password = $_POST['password'];

            $userModel = new UserModel();
            $user = $userModel->loginByUsername($username, $password);

            if (is_object($user)) {
                // Login successful
                $_SESSION['user_id'] = $user->getId();
                $_SESSION['username'] = $user->getUsername();
                header('Location:' . $path . '?action=goToHome');//à changer
                exit();
            } else {
                // Login failed
                $dVueError[] = 'Invalid username or password';
                echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
            }
        } else {
            $dVueError[] = 'Please enter both username and password';
            echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
        }
    }


}