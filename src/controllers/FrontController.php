<?php

namespace controllers;

use managers\AuthManager;

class FrontController
{
    public $router;
    private const METHODE = 'GET|POST';

    public function __construct()
    {
        global $twig, $path;
        session_start();
        $this->router = new \AltoRouter();
        $this->setRoutes();

        $GLOBALS['host'] = "172.0.0.1";
        $twig->addGlobal('path', $path);
        if (isset($_SESSION['id'])){
            $twig->addGlobal('userId', $_SESSION['id']);
        }

        $this->matching();
    }

    protected function setRoutes(): void
    {
        global $twig, $path;
        try {
            if ($path !== '/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master-php') {
                $this->router->setBasePath($path);
            }

            $this->router->map('GET', '/index.php', 'AuthController');
            $this->router->map(self::METHODE, '/[a:action]?', 'AuthController');

            $this->router->map(
                self::METHODE,
                '/user/spectacle/[a:action]/[i:page]?'
                , 'SpectacleController'
            );
            $this->router->map(
                self::METHODE,
                '/user/spectacle/change/[a:action]/[i:idSpectacle]?'
                , 'SpectacleController'
            );
            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/fixture/[a:action]/[i:page]?'
                , 'SpectacleController'
            );
            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/fixture/change/[a:action]/[i:idFixture]?'
                , 'SpectacleController'
            );

            $this->router->map(self::METHODE, '/user/fixture/[a:action]?', 'FixtureController');
            $this->router->map(self::METHODE, '/user/fixture/change/[a:action]/[i:idFixture]', 'FixtureController');
            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/scene/[a:action]/[i:page]?'
                , 'SceneController'
            );
            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/scene/change/[a:action]/[i:idScene]'
                , 'SceneController'
            );

            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/sequence/[a:action]/[i:place]?'
                , 'SequenceController'
            );
            $this->router->map(
                self::METHODE,
                '/user/spectacle/[i:idSpectacle]/sequence/change/[a:action]/[i:idSequence]/[i:place]?'
                , 'SequenceController'
            );

        } catch (\Exception $exception) {
            $dVueError[] = $exception->getMessage();
            echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
        }
    }

    public function matching(): void
    {
        global $twig;

        $match = $this->router->match();
        $dVueError = [];

        if (!$match) {
            $dVueError[] = 'Erreur 404';
            echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
        } else{
            $controller = $match['target'] ?? null;
            $action = $match['params']['action'] ?? null;
            try {
                $controller = '\\controllers\\' . $controller;
                $controller = new $controller;

                if (empty($action)) {
                    $action = 'goToHome';
                }

                if (is_callable(array($controller, $action))) {

                    call_user_func_array(array($controller, $action), array($match['params']));
                } else {
                    $dVueError[] = 'Mauvaise action';
                    echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
                }
            } catch (\Error $error) {
                $dVueError[] = $error->getMessage();
                echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
            } catch (\Exception $exception) {
                $dVueError[] = $exception->getMessage();
                echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
            } catch (\PDOException $e) {
                $dVueError[] = $e->getMessage();
                echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
            }
        }
    }
}

