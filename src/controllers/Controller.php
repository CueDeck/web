<?php
namespace controller;

use config\Validation;
use entities\Device;
use Exception;
use models\DeviceModel;
use PDOException;

class Controller
{
    public function __construct() {
        global $twig;
        session_start();

        $dVueError = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch ($action) {
                case 'showDevices':
                case null:
                    $this->showDevices($dVueError);
                    break;
                case 'addDeviceForm':
                    $this->addDeviceForm($dVueError);
                    break;
                case 'addDevice':
                    $this->addDevice($dVueError);
                    break;
                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            }
        } catch (PDOException $e){
            $dVueError[] = 'Erreur BDD';
        } catch (Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
        }
        exit(0);
    }
    private function showDevices(array $dVueError = []): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', ['devices' => $model->getAllDevices()]); // Call the view
    }

    private function addDeviceForm(array $dVueError = []): void
    {
        global $twig;
        echo $twig->render('AddDeviceView.html');
    }

    private function addDevice(array $dVueError = []): void
    {
        global $twig;

        $id = NULL;
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;

        try {
            Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        } catch (\Exception $e) {
            $dVueError[] = $e->getMessage();
            echo $twig->render('AddDeviceView.html', ['dVueError' => $dVueError]);
            return;
        }

        $device = new Device($id, $address, $brand, $model, $type);
        $deviceModel = new DeviceModel();
        $idDevice = $deviceModel->addDevice($device);
        // Ajout du canal
        // Grégoire oublie pas stp
        $this->showDevices();
    }

}