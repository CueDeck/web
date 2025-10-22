<?php
namespace controller;

use models\UserModel;
use config\Validation;

class CtrlHome{

    public function __construct(){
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
        header('Location:' . $GLOBALS['path']. '/user/'. $_SESSION['id'] .'/showDevices');
        exit();
    }

    public function signIn(): void {
        global $twig;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['email']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $password = $_POST['password'];

            Validation::sanitize($username, 'string',$dVueError);
            Validation::sanitize($email, 'email',$dVueError);
            Validation::sanitize($password, 'string',$dVueError);
            if(!empty($dVueError)) {
                global $twig;
                echo $twig->render('Sign_In.html', ['dVueError' => $dVueError]);
                return;
            }
            

            $userModel = new UserModel();
            //verification if the username or the email already exist
            if ($userModel->getUserByUsername($username) || $userModel->getUserByEmail($email)) {
                    $dVueError[] = 'Username or email already exists';
                    echo $twig->render('Sign_In.html', ['dVueError' => $dVueError]);
                    exit();
            }

            $success = $userModel->register($username, $email, $password);

            if ($success) {
                $this->goToLogin();
                exit();
            } else {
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
        global $twig;
        $dVueError = [];
        if (isset($_POST['username']) && isset($_POST['password'])) {
            $username = $_POST['username'];
            $password = $_POST['password'];

            if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
                $userModel = new UserModel();
                Validation::sanitize($username, 'email',$dVueError);
                Validation::sanitize($password, 'string',$dVueError);
                if(!empty($dVueError)) {
                    global $twig;
                    echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
                    return;
                }

                $success = $userModel->loginByEmail($username, $password);

                if ($success) {
                    $user = $userModel->getUserByEmail($username)[0];
                    $userModel->setRole($user);
                    if ($userModel->isAdmin()) {
                        header('Location:' . $GLOBALS['path'] . '/admin/showUsers');
                        exit();
                    }

                    $this->goToDevice();
                    exit();
                } else {
                    $dVueError[] = 'Invalid email or password';
                    echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
                }
            } else {
                $userModel = new UserModel();
                Validation::sanitize($username, 'string');
                Validation::sanitize($password, 'string');

                if(!empty($dVueError)) {
                    global $twig;
                    echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
                    return;
                }

                $success = $userModel->loginByUsername($username, $password);

                if ($success) {
                    $user = $userModel->getUserByUsername($username)[0];
                    $userModel->setRole($user);
                    if ($userModel->isAdmin()) {
                        header('Location:' . $GLOBALS['path'] . '/admin/showUsers');
                        exit();
                    }

                    $this->goToDevice();
                    exit();
                } else {
                    $dVueError[] = 'Invalid username or password';
                    echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
                }
            }
        } else {
            $dVueError[] = 'Please enter both username or email and password';
            echo $twig->render('Log_In.html', ['dVueError' => $dVueError]);
        }
    }


    /**
     * Logs out the current user and ends the session.
     *
     * This method clears all session data, destroys the session,
     * resets the $_SESSION superglobal, and redirects the user
     * to the homepage.
     *
     * @return void
     */
    public function logout(): void {
        session_unset();
        session_destroy();
        $_SESSION = [];
        header('Location:' . $GLOBALS['path'] . '/');
        exit();
    }
    
}