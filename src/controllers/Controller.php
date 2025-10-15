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
                case null:
                    $this->showDevices($dVueError);
                    break;
                case 'addDeviceForm':
                    $this->addDeviceForm($dVueError);
                    break;
                case 'addDevice':
                    $this->addDevice($dVueError);
                    break;
                case 'deleteDevice':
                    $this->deleteDevice($dVueError);
                    break;
                case 'updateDeviceForm':
                    $this->updateDeviceForm($_REQUEST['deviceId'], $dVueError);
                    break;
                case 'updateDevice':
                    $this->updateDevice($dVueError);
                    break;
                case 'showListSequence':
                    $this->showListSequence($dVueError);
                    break;
                
                case 'addSequence':
                    $this->goToaddSequence($dVueError);
                    break;

                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render('Erreur.html', ['dVueError' => $dVueError]);
            }
        } catch (PDOException $e){
            $dVueError[] = 'Erreur BDD';
        } catch (\Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('Erreur.html', ['dVueError' => $dVueError]);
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
        $id = NULL;
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;

        Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        if(!empty($dVueError)) {
            global $twig;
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

    private function deleteDevice(array $dVueError = []): void
    {
        $deviceId = isset($_REQUEST['deviceId']) ? (int)$_REQUEST['deviceId'] : null;
        if ($deviceId === null) {
            $dVueError[] = "Invalid device ID.";
            global $twig;
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            return;
        }

        $deviceModel = new DeviceModel();
        $deviceModel->deleteDevice($deviceId);

        $this->showDevices();
    }

    private function updateDeviceForm(int $deviceId, array $dVueError = []): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('UpdateDeviceView.html', ['device' => $model->getDeviceById($deviceId)]);
    }

    private function updateDevice(array $dVueError = []): void
    {
        $id = $_REQUEST['deviceId'];
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;

        Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        if(!empty($dVueError)) {
            global $twig;
            echo $twig->render('UpdateDeviceView.html', ['dVueError' => $dVueError]);
            return;
        }

        $device = new Device($id, $address, $brand, $model, $type);
        $model = new DeviceModel();
        $model->updateDevice($device);
        $this->showDevices();
    }

    public function addSequence(array $dVueError = []): void
    {
        $name = $_POST['name'] ?? null;
        var_dump($name);
        echo "</br>";
        $model = new SequenceModel();
        $model->addSequence($name);
        // validation
        $this->showListSequence($dVueError);  
    }

    public function showListSequence(array $dVueError = []): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', ['sequences' => $model->getAllSequence()]); // Call the view
    }

    public function goToAddSequence(): void
    {
        global $twig;
        echo $twig->render('AddSequenceView.html');
         // Call the view
    }
}