<?php
namespace controller;

class FrontController{
    public $router;

    public function __construct(){
        global $twig, $path;
        session_start();
        $this->router = new \AltoRouter();
        $this->setRoutes();
        $twig->addGlobal('path', $path);
        if (isset($_SESSION['id'])){
            $twig->addGlobal('userId', $_SESSION['id']);
        }

        $this->matching();
    }

    protected function setRoutes(): void {
        global $twig, $path;
        try {
            $this->router->setBasePath($path);
            $this->router->map('GET', '/index.php', 'CtrlHome');
            $this->router->map('GET|POST', '/[a:action]?', 'CtrlHome');
            $this->router->map('GET|POST','/user/[i:userId]/[a:action]/[i:page]?','CtrlUser'); //affichage et ajout de scenes, device et config
            $this->router->map('GET|POST','/user/[i:userId]/change/[a:action]/[i:id]?','CtrlUser'); //modification et suppression de scenes, device et config
            $this->router->map('GET|POST','/user/[i:userId]/config/[a:action]/[i:idScene]/[i:page]?','CtrlUser'); //affichage et ajout de configurations
            $this->router->map('GET|POST','/user/[i:userId]/config/change/[a:action]/[i:idScene]/[i:canal]','CtrlUser'); //modification et suppression de configurations
            $this->router->map('GET', '/admin/[a:action]/[i:page]?','CtrlAdmin'); //affichage des users
            $this->router->map('GET|POST', '/admin/change/[a:action]/[i:idUser]?','CtrlAdmin'); //modification des users

        } catch (\Exception $exception) {
            $dVueError[] = $exception->getMessage();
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
            $controller = $match['target'] ?? null;
            $action = $match['params']['action'] ?? null;

            // Validation de l'action a faire
            switch ($controller){
                case 'CtrlAdmin':
                    $model = new \models\UserModel();
                    if (!$model->isAdmin() || !$model->asGoodId($match['params']['userId'])) {
                        $dVueError[] = 'Accès refusé';
                        echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                        return;
                    }
                    break;
                case 'CtrlUser':
                    $model = new \models\UserModel();
                    if (!$model->isUser() || !$model->asGoodId($match['params']['userId'])) {
                        $dVueError[] = 'Accès refusé';
                        echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                        return;
                    }
                    break;
            }

            try {
                $controller = '\\controller\\' . $controller;
                $controller = new $controller;


                if (empty($action)) {
                    $action = 'goToHome';
                }

                if (is_callable(array($controller, $action))) {
                    call_user_func_array(array($controller, $action),
                        array($match['params']));
                }
                else {
                    $dVueError[] = 'Mauvaise action';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
                }
            } catch (\Error $error) {
                $dVueError[] = $error->getMessage();
                echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            } catch (\Exception $exception) {
                $dVueError[] = $exception->getMessage();
                echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            }
        }
    }
}

