<?php
namespace controller;

use models\DeviceModel;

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
                    $this->showDevices();
                    break;
                case 'showDevices':
                    $this->showDevices();
                    break;
                case 'addDevice':
                    $this->addDevice();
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
    private function showDevices(): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', ['devices' => $model->getAllDevices()]); // Call the view
    }

    private function addDevice(): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('AddDeviceView.html');
    }
}