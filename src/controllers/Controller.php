<?php

namespace controller;

use models\ConfigModel;
use models\DeviceModel;
use PDO;

class Controller
{
    public function __construct() {
        global $twig;
        session_start();

        $dVueError = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch ($action) {
                case null:
                    //$this->showDevices();
                    $this->showConfig();
                    break;
                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render();
            }
        } catch (PDOexection $e){
            $dVueError[] = 'Erreur BDD';
        } catch (Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('er', ['dVueError' => $dVueError]);
        }
        exit(0);
    }
    public function showDevices(): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', [
            'devices' => $model->getAllDevices()
        ]);
        // Call the view
    }

    public function showConfig()
    {
        global $twig;
        $model = new ConfigModel();
        echo $twig->render('ConfigView.html', [
            'configurations' => $model->getAllConfig()
        ]);
    }

}