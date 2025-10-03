<?php
namespace controleurs;

use entities\Scene;
use models\SceneModel;
use Exception;
use PDOException;
use config\Validation;

class CtrlUser
{
    public function __construct()
    {
        global $twig; // nécessaire pour utiliser variables globales
        // on démarre ou reprend la session pas utilisée ici
        session_start();

        //debut

        //on initialise un tableau d'erreur
        $dvueErreur = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch($action) {
                //pas d'action, on réinitialise 1er appel
                case null:
                    $this->AfficheTtScenes($dvueErreur);
                    break;

                case 'afficheScene':
                    $this->AfficheTtScenes($dvueErreur);
                    break;

                case 'ajouterSceneForm':
                    $this->AjouterScenesForm($dvueErreur);
                    break;

                case 'ajouterScene':
                    $this->AjouterScenes($dvueErreur);
                    break;

                    //mauvaise action
                default:
                    $dvueErreur[] = "Erreur d'appel php";
                    echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
                    break;
            }
        } catch (PDOException $e) {
            //si erreur BD, pas le cas ici
            $dvueErreur[] = 'Erreur inattendue!!! ';
        } catch (Exception $e2) {
            $dvueErreur[] = 'Erreur inattendue!!! ';
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }

        //fin
        exit(0);
    }//fin constructeur

    public function AfficheTtScenes(array $dvueErreur = []) {
        global $twig;
        try {
            $model = new SceneModel();
            $tabScene = $model->getAllScene();
            echo $twig->render('listeScenes.html', [
                'tabScene' => $tabScene,
                'dvueErreur' => $dvueErreur
            ]);
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la récupération des scènes : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function AjouterScenesForm(array $dvueErreur = []) {
        global $twig;

        echo $twig->render('formScenes.html', ['dvueErreur' => $dvueErreur]);
    } 

    public function AjouterScenes(array $dvueErreur = []) {
        global $twig;

        $nom = $_POST['nom'] ?? null;
        $duree = (int) $_POST['duree'] ?? null;
        $fadeIn = (int) $_POST['fadeIn'] ?? null;
        $fadeOut = (int) $_POST['fadeOut'] ?? null;
        $intensite = (int) $_POST['intensite'] ?? null;
        $date = date('Y-m-d');

        Validation::val_formScene($nom, $duree, $fadeIn, $fadeOut, $intensite, $dvueErreur);
        if (!empty($dvueErreur)) {
            echo $twig->render('formScenes.html', ['dvueErreur' => $dvueErreur]);
            return;
        }

        $scene = new Scene($nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $model = new SceneModel();
        $model->ajouterScene($scene);
        $this->AfficheTtScenes();

    }

}//fin class
