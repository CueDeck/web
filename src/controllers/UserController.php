<?php
namespace controller;

use models\UserModel;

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

    function goToSignIn(){
        global $twig;
        echo $twig->render('Sign_In.html', []);
    }
    
    function goTologin(){
        global $twig;
        echo $twig->render('Log_In.html', []);
    }

    function goToHome(){
        global $twig;
        echo $twig->render('Home.html', []);
    }

}