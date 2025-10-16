<?php

namespace controller;
class FrontController{
    public $router;

    public function __construct(){
        $this->router = new \AltoRouter();
        $this->setRoutes();
        $this->matching();
    }

    protected function setRoutes(): void {
        global $twig, $path;
        try {
            $this->router->setBasePath($path);
            // $this->router->map('GET|POST', '/user/[a:action]?', 'CtrlUser');
            // $this->router->map('GET', '/user/[a:action]?/[i:id]?/[i:page]','UserController');
            $this->router->map('GET|POST','/[a:action]?/[i:deviceId]?/[i:id]?/[i:page]?/[i:scene]?','CtrlUser');
            // $this->router->map('GET','/login', 'vus.php');
            
        } catch (\Exception $exception) { 
            $dVueError[] = 'Erreur';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
    }

    public function matching(): void {
        global $twig;
        $match = $this->router->match();
        $dVueError = [];
        if (!$match) {
            $dVueError[] = 'Erreur 404';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
        else{
            echo 'match found </br>';
            $controller = $match['target'] ?? null;
            $action = $match['params']['action'] ?? null;
            
            // Validation de l'action a faire

            try {
                $controller = '\\controller\\' . $controller;
                var_dump($controller);
                $controller = new $controller;
                var_dump($controller);
                if (is_callable(array($controller, $action))) {
                    call_user_func_array(array($controller, $action),
                        array($match['params']));
                }
                else {
                    $dVueError[] = 'Mauvaise action';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                }
            } catch (\Error $error) {
                $dVueError[] = 'Pas de controller';
                echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            }
        }
    }
}


?>