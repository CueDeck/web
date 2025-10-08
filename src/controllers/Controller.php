<?php

namespace controller;

use config\Validation;
use entities\Config;
use models\ConfigModel;
use PDOException;
use Exception;

class Controller
{
    public function __construct() {
        global $twig;
        session_start();

        $cVueError = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch ($action) {
                case null:
                    //$this->showDevices();
                    $this->showConfig();
                    break;
                case 'addConfForm':
                    $this->addConfForm($cVueError);
                    break;
                case 'validationFormConf':
                    $this->addConf($cVueError);
                    break;
                case 'supprimerConfig':
                    $this->supprimerConfig($cVueError);
                    break;
                default:
                    $cVueError[] = 'Erreur';
                    echo $twig->render('Error.html', ['cVueError' => $cVueError]);
                    echo $cVueError[0];
            }
        } catch (PDOException $e){
            $cVueError[] = 'Erreur BDD';
        } catch (Exception $e2){
            $cVueError[] = 'Erreur';
            echo $twig->render('Error.html', ['cVueError' => $cVueError]);
        }
        exit(0);
    }
/**    public function showDevices(): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', [
            'devices' => $model->getAllDevices()
        ]);
        // Call the view
    }
 * */

    private function showConfig()
    {
        global $twig;
        $model = new ConfigModel();
        echo $twig->render('ConfigView.html', [
            'configurations' => $model->getAllConfig()
        ]);
    }

    private function addConfForm(array $vueError = []){
        global $twig;
        echo $twig->render('addConfView.html');
    }

    private function addConf(array $vueError = []){
        global $twig;

        $scene = $_POST['scene'];
        $canal = $_POST['canal'];
        $value = $_POST['value'];

        try {
            $cVueError = [];
            Validation::val_formConf($scene, $canal, $value, $cVueError);
        }
        catch (Exception $e){
            $cVueError[] = $e->getMessage();
            echo $twig->render('addConfView.html', ['dVueError' => $cVueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->addConf($conf);
        $this->showConfig();
    }

    private function supprimerConfig(array $vueError = [])
    {
        $scene = $_REQUEST['scene'];
        $confModel = new ConfigModel();
        $confModel->deleteConf($scene);
        $this->showConfig();
    }

}