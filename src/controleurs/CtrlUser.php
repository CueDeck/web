<?php
namespace controleurs;

class CtrlUser
{
    public function __construct()
    {
        global $twig; // nécessaire pour utiliser variables globales
        // on démarre ou reprend la session pas utilisée ici
        session_start();

        //debut

        //on initialise un tableau d'erreur
        $dVueEreur = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch($action) {
                //pas d'action, on réinitialise 1er appel
                case null:
                    $this->AfficheTtScenes($dVueEreur);
                    break;

                case 'afficheScene':
                    $this->AfficheTtScenes($dVueEreur);
                    break;

                    //mauvaise action
                default:
                    $dVueEreur[] = "Erreur d'appel php";
                    echo $twig->render('vuephp1.html', ['dVueEreur' => $dVueEreur]);
                    break;
            }
        } catch (\PDOException $e) {
            //si erreur BD, pas le cas ici
            $dVueEreur[] = 'Erreur inattendue!!! ';
        } catch (\Exception $e2) {
            $dVueEreur[] = 'Erreur inattendue!!! ';
            echo $twig->render('erreur.html', ['dVueEreur' => $dVueEreur]);
        }

        //fin
        exit(0);
    }//fin constructeur

    public function AfficheTtScenes(array $dVueEreur = []) {
        global $twig;
        try {
            $model = new \models\SceneModel();
            $tabScene = $model->getAllScene();
            echo $twig->render('listeScenes.html', [
                'tabScene' => $tabScene,
                'dVueEreur' => $dVueEreur
            ]);
        } catch (\Exception $e) {
            $dVueEreur[] = "Erreur lors de la récupération des scènes : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dVueEreur' => $dVueEreur]);
        }
    }

    public function AjouteScenes(array $dVueEreur = []) {
        global $twig;
        try {
            
        } catch (\Exception $e) {
            $dVueEreur[] = "Erreur lors de la création de la scène : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dVueEreur' => $dVueEreur]);
        }
    }

}//fin class
