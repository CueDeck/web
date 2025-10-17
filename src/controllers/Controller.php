<?php
namespace controller;

use config\Validation;
use entities\Device;
use entities\Channel;
use Exception;
use models\DeviceModel;
use models\ChannelModel;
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
                case 'deleteDevice':
                    $this->deleteDevice($dVueError);
                    break;
                case 'updateDeviceForm':
                    $this->updateDeviceForm($_REQUEST['deviceId'], $dVueError);
                    break;
                case 'updateDevice':
                    $this->updateDevice($dVueError);
                    break;
                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render('Erreur.html', ['dVueError' => $dVueError]);
            }
        } catch (PDOException $e){
            $dVueError[] = 'Erreur BDD';
        } catch (Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('Erreur.html', ['dVueError' => $dVueError]);
        }
        exit(0);
    }
    private function showDevices(array $dVueError = []): void
    {
        global $twig;
        $deviceModel = new DeviceModel();
        $channelModel = new ChannelModel();
        
        $devices = $deviceModel->getAllDevices();
        $deviceChannels = [];
        
        ### Récupérer le nombre de channels pour chaque device
        foreach ($devices as $device) {
            $channels = $channelModel->getChannelsByDeviceId($device->getId());
            $deviceChannels[$device->getId()] = count($channels);
        }
        
        echo $twig->render('DeviceView.html', [
            'devices' => $devices,
            'deviceChannels' => $deviceChannels
        ]);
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
        
        ### Récupérer le nombre de channels et leurs types
        $numChannels = isset($_POST['numChannels']) ? (int)$_POST['numChannels'] : 0;
        $channelTypes = $_POST['channelTypes'] ?? [];
        $channelTechnical = $_POST['channelTechnical'] ?? [];

        ### Valider seulement le device d'abord
        Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        if(!empty($dVueError)) {
            global $twig;
            echo $twig->render('AddDeviceView.html', ['dVueError' => $dVueError]);
            return;
        }

        ### Créer le device et récupérer son ID
        $device = new Device($id, $address, $brand, $model, $type);
        $deviceModel = new DeviceModel();
        $deviceModel->addDevice($device);
        $idDevice = $deviceModel->getLastInsertedId();
        
        ### Maintenant valider les channels avec l'ID disponible
        Validation::val_formChannels($numChannels, $channelTypes, $channelTechnical, $dVueError);
        
        ### Créer les channels avec l'ID récupéré
        if ($numChannels > 0 && empty($dVueError)) {
            $channelModel = new ChannelModel();
            for ($i = 1; $i <= $numChannels; $i++) {
                $channelType = $channelTypes[$i-1] ?? 'R'; // Par défaut : Rouge
                $isTechnical = isset($channelTechnical[$i-1]) ? (bool)$channelTechnical[$i-1] : false;
                
                $channel = new Channel($idDevice, $i, $channelType, $isTechnical);
                $channelModel->addChannel($channel);
            }
        }
        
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

        ### Supprimer d'abord tous les channels liés au device
        $channelModel = new ChannelModel();
        $channelModel->deleteChannelsByDeviceId($deviceId);
        
        // Puis supprimer le device
        $deviceModel = new DeviceModel();
        $deviceModel->deleteDevice($deviceId);

        $this->showDevices();
    }

    private function updateDeviceForm(int $deviceId, array $dVueError = []): void
    {
        global $twig;
        $deviceModel = new DeviceModel();
        $channelModel = new ChannelModel();
        
        $device = $deviceModel->getDeviceById($deviceId);
        $channels = $channelModel->getChannelsByDeviceId($deviceId);
        
        echo $twig->render('UpdateDeviceView.html', [
            'device' => $device,
            'channels' => $channels
        ]);
    }

    private function updateDevice(array $dVueError = []): void
    {
        $id = $_REQUEST['deviceId'];
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;
        
        ### Récupérer les données des channels existants
        $numChannels = isset($_POST['numChannels']) ? (int)$_POST['numChannels'] : 0;
        $channelTypes = $_POST['channelTypes'] ?? [];
        $channelTechnical = $_POST['channelTechnical'] ?? [];

        Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        Validation::val_formChannels($numChannels, $channelTypes, $channelTechnical, $dVueError);
        if(!empty($dVueError)) {
            global $twig;
            echo $twig->render('UpdateDeviceView.html', ['dVueError' => $dVueError]);
            return;
        }

        $device = new Device($id, $address, $brand, $model, $type);
        $deviceModel = new DeviceModel();
        $deviceModel->updateDevice($device);
        
        ### Mise à jour des channels liés
        $channelModel = new ChannelModel();
        
        ### Supprimer tous les anciens channels du device
        $channelModel->deleteChannelsByDeviceId($id);
        
        ### Recréer les channels avec les nouvelles données
        for ($i = 1; $i <= $numChannels; $i++) {
            $channelType = $channelTypes[$i-1] ?? 'R'; // Par défaut : Rouge
            $isTechnical = isset($channelTechnical[$i-1]) ? (bool)$channelTechnical[$i-1] : false;
            
            $channel = new Channel($id, $i, $channelType, $isTechnical);
            $channelModel->addChannel($channel);
        }
        
        $this->showDevices();
    }
}