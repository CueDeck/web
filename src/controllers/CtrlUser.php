<?php
namespace controller;

use Exception;
use PDOException;

use config\Validation;

use models\SceneModel;
use models\DeviceModel;
use models\SequenceModel;
use models\ChannelModel;

use entities\Device;
use entities\Channel;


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
                case 'showDevices':
                case null:
                    $this->showDevices($dvueErreur);
                    break;
                case 'addDeviceForm':
                    $this->addDeviceForm($dvueErreur);
                    break;
                case 'addDevice':
                    $this->addDevice($dvueErreur);
                    break;
                case 'deleteDevice':
                    $this->deleteDevice($dvueErreur);
                    break;
                case 'updateDeviceForm':
                    $this->updateDeviceForm($_REQUEST['deviceId'], $dvueErreur);
                    break;
                case 'updateDevice':
                    $this->updateDevice($dvueErreur);
                    break;
                case 'swapChannels':
                    $this->swapChannels($dvueErreur);
                    break;
                case 'exportDeviceConfig':
                    $this->exportDeviceConfig($dvueErreur);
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
                case 'supprimerScenes':
                    $this->SupprimerScenes($dvueErreur);
                    break;

                case 'modifierSceneForm':
                    $this->ModifierSceneForm( $dvueErreur);
                    break;
                case 'modifierScene':
                    $this->ModifierScene($dvueErreur);
                    break;
                case 'showListSequence':
                    $this->showListSequence();
                    break;

                //mauvaise action
                default:
                    $dvueErreur[] = "Erreur d'appel php";
                    echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
                    break;
            }
        } catch (PDOException $e) {
            //si erreur BD, pas le cas ici
            $dvueErreur[] = 'Erreur inattendue!!! \n' . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        } catch (Exception $e2) {
            $dvueErreur[] = 'Erreur inattendue!!! \n' . $e2->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }
        exit(0);
    }//fin constructeur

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

    private function addDeviceForm(array $dvueErreur = []): void
    {
        global $twig;
        echo $twig->render('AddDeviceView.html');
    }

    private function addDevice(array $dVueError = []): void{
        $id = NULL;
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;
        
        ### Récupérer le nombre de channels et leurs types
        $numChannels = isset($_POST['numChannels']) ? (int)$_POST['numChannels'] : 0;
        $channelTypes = $_POST['channelTypes'] ?? [];
        $channelTechnical = $_POST['channelTechnical'] ?? [];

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

    private function deleteDevice(array $dVueError = []): void{
        $deviceId = isset($_REQUEST['deviceId']) ? (int)$_REQUEST['deviceId'] : null;
        if ($deviceId === null) {
            $dVueError[] = "Invalid device ID.";
            global $twig;
            echo $twig->render('Error.html', ['dVueError' => $dVueError]);
            return;
        }

        ### Supprimer d'abord tous les channels liés au device
        $channelModel = new ChannelModel();
        $channelModel->deleteChannels($deviceId);
        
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
        
        ### Recréer les channels avec les nouvelles données
        // Récupérer les anciens channels
        $existingChannels = $channelModel->getChannelsByDeviceId($id);
        
        // Boucler sur le nouveau nombre de channels
        for ($i = 1; $i <= $numChannels; $i++) {
            $channelType = $channelTypes[$i-1] ?? 'R';
            $isTechnical = isset($channelTechnical[$i-1]) ? (bool)$channelTechnical[$i-1] : false;
            
            // Chercher si un channel existant correspond à ce numéro
            $existingChannel = null;
            /** @var Channel $channel */
            foreach ($existingChannels as $channel) {
                if ($channel->getNumChannel() == $i) {
                    $existingChannel = $channel;
                    break;
                }
            }
            
            if ($existingChannel) {
                // Vérifier si une mise à jour est nécessaire
                if ($existingChannel->getType() !== $channelType || 
                    $existingChannel->getIsTechnical() !== $isTechnical) {
                    // Mettre à jour le channel existant
                    $updatedChannel = new Channel($id, $i, $channelType, $isTechnical);
                    $channelModel->updateChannel($updatedChannel, $id, $i);
                }
                // Sinon, aucune modification nécessaire
            } else {
                // Nouveau channel à ajouter
                $newChannel = new Channel($id, $i, $channelType, $isTechnical);
                $channelModel->addChannel($newChannel);
            }
        }
        
        // Supprimer les channels en trop si le nombre a diminué
        foreach ($existingChannels as $channel) {
            if ($channel->getNumChannel() > $numChannels) {
                $channelModel->deleteChannelByNum($channel->getId(), $channel->getNumChannel());
            }
        }

        $this->showDevices();
    }

    private function swapChannels(array $dVueError = []): void
    {
        global $twig;
        
        $deviceId = isset($_POST['deviceId']) ? (int)$_POST['deviceId'] : null;
        $channel1Num = isset($_POST['channel1']) ? (int)$_POST['channel1'] : null;
        $channel2Num = isset($_POST['channel2']) ? (int)$_POST['channel2'] : null;
        
        // Validation
        if (!$deviceId || !$channel1Num || !$channel2Num) {
            $dVueError[] = "Données invalides pour l'échange de channels.";
            $this->updateDeviceForm($deviceId, $dVueError);
            return;
        }
        
        if ($channel1Num === $channel2Num) {
            $dVueError[] = "Impossible d'échanger un channel avec lui-même.";
            $this->updateDeviceForm($deviceId, $dVueError);
            return;
        }
        
        try {
            $channelModel = new ChannelModel();
            $channels = $channelModel->getChannelsByDeviceId($deviceId);
            
            // Trouver les deux channels à échanger
            $channel1 = null;
            $channel2 = null;
            
            foreach ($channels as $channel) {
                if ($channel->getNumChannel() == $channel1Num) {
                    $channel1 = $channel;
                }
                if ($channel->getNumChannel() == $channel2Num) {
                    $channel2 = $channel;
                }
            }
            
            if (!$channel1 || !$channel2) {
                $dVueError[] = "Un ou plusieurs channels non trouvés.";
                $this->updateDeviceForm($deviceId, $dVueError);
                return;
            }
            
            // Effectuer l'échange
            // Sauvegarder les données du channel1
            $tempType = $channel1->getType();
            $tempIsTechnical = $channel1->getIsTechnical();
            
            // Channel1 prend les données du channel2
            $updatedChannel1 = new Channel($deviceId, $channel1Num, $channel2->getType(), $channel2->getIsTechnical());
            $channelModel->updateChannel($updatedChannel1, $deviceId, $channel1Num);
            
            // Channel2 prend les données sauvegardées du channel1
            $updatedChannel2 = new Channel($deviceId, $channel2Num, $tempType, $tempIsTechnical);
            $channelModel->updateChannel($updatedChannel2, $deviceId, $channel2Num);
            
            // Message de succès (optionnel)
            $dVueError[] = "Échange des channels $channel1Num et $channel2Num effectué avec succès.";
            
        } catch (Exception $e) {
            $dVueError[] = "Erreur lors de l'échange des channels : " . $e->getMessage();
        }
        
        $this->updateDeviceForm($deviceId, $dVueError);
    }

    private function exportDeviceConfig(array $dVueError = []): void
    {
        $deviceId = isset($_REQUEST['deviceId']) ? (int)$_REQUEST['deviceId'] : null;
        
        if (!$deviceId) {
            $dVueError[] = "ID de device invalide pour l'export.";
            $this->showDevices($dVueError);
            return;
        }
        
        try {
            $deviceModel = new DeviceModel();
            $channelModel = new ChannelModel();
            
            $device = $deviceModel->getDeviceById($deviceId);
            $channels = $channelModel->getChannelsByDeviceId($deviceId);
            
            if (!$device) {
                $dVueError[] = "Device non trouvé.";
                $this->showDevices($dVueError);
                return;
            }
            
            // Préparer les données d'export
            $exportData = [
                'device' => [
                    'model' => $device->getModel(),
                    'brand' => $device->getBrand(),
                    'type' => $device->getType(),
                    'address' => $device->getAddress()
                ],
                'channels' => [],
                'export_info' => [
                    'date' => date('Y-m-d H:i:s'),
                    'version' => '1.0',
                    'total_channels' => count($channels)
                ]
            ];
            
            // Ajouter les channels
            foreach ($channels as $channel) {
                $exportData['channels'][] = [
                    'num_channel' => $channel->getNumChannel(),
                    'type' => $channel->getType(),
                    'is_technical' => $channel->getIsTechnical()
                ];
            }
            
            // Générer le JSON
            $jsonData = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            // Nom du fichier
            $filename = sprintf(
                'device_%s_%s_%s.json',
                $device->getBrand(),
                $device->getModel(),
                date('Y-m-d_H-i-s')
            );
            
            // Nettoyer le nom de fichier
            $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
            
            // Headers pour téléchargement
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($jsonData));
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
            
            // Sortir le JSON
            echo $jsonData;
            exit;
            
        } catch (Exception $e) {
            $dVueError[] = "Erreur lors de l'export : " . $e->getMessage();
            $this->showDevices($dVueError);
        }
    }

    public function AfficheTtScenes(array $dvueErreur = []) {
        global $twig, $limit;

        $page = (int)($_GET['page'] ?? 1);  
        $offset = ($page - 1) * $limit;

        try {
            $model = new SceneModel();
            $tabScene = $model->getScenesByPage($offset, $limit);
            $totalScenes = $model->getNbScenes();
            $totalPages = ceil($totalScenes / $limit);
            echo $twig->render('listeScenes.html', [
                'tabScene' => $tabScene,
                'dvueErreur' => $dvueErreur,
                'page' => $page,
                'totalPages' => $totalPages
            ]);
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la récupération des scènes : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function AjouterScenesForm(array $dvueErreur = []) {
        global $twig;
        
        echo $twig->render('formScenesAdd.html', ['dvueErreur' => $dvueErreur]);
    } 

    public function AjouterScenes(array $dvueErreur = []): void {
        global $twig;

        $nom = $_POST['nom'] ?? null;
        $duree = (int) $_POST['duree'] ?? null;
        $fadeIn = (int) $_POST['fadeIn'] ?? null;
        $fadeOut = (int) $_POST['fadeOut'] ?? null;
        $intensite = (int) $_POST['intensite'] ?? null;
        $date = date('Y-m-d');

        Validation::val_formScene($nom, $duree, $fadeIn, $fadeOut, $intensite, $dvueErreur);
        if (!empty($dvueErreur)) {
            echo $twig->render('formScenesAdd.html', ['dvueErreur' => $dvueErreur]);
            return;
        }

        $model = new SceneModel();
        $model->ajouterScene(null,$nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $this->AfficheTtScenes();
    }

    public function SupprimerScenes(array $dvueErreur = []): void {
        global $twig;

        $ids = $_POST['ids'];

        if (empty($ids)) {
            $dvueErreur[] = "Aucune scène sélectionnée pour suppression.";
            $this->AfficheTtScenes($dvueErreur);
            return;
        }

        try {
            $model = new SceneModel();
            foreach ($ids as $id) {
                $model->supprimerScene( $id );
            }
            $this->AfficheTtScenes();
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la suppression : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function ModifierSceneForm(array $dvueErreur = []): void {
        global $twig;

        $id = $_GET['id'];
        #Validation::val_idScene($id, $dvueErreur);
        if (!empty($dvueErreur)){
            return;
        }
        $model = new SceneModel();
        $scene = $model->getById($id);
        
        echo $twig->render('formScenesModif.html', ['dvueErreur' => $dvueErreur, 'scene' => $scene]);
    }

    public function ModifierScene(array $dvueErreur = []): void {
        global $twig;

        $id = $_POST['id'];
        $nom = $_POST['nom'] ?? null;
        $duree = (int) $_POST['duree'] ?? null;
        $fadeIn = (int) $_POST['fadeIn'] ?? null;
        $fadeOut = (int) $_POST['fadeOut'] ?? null;
        $intensite = (int) $_POST['intensite'] ?? null;
        $date = date('Y-m-d');

        #Validation::val_idScene($id, $dvueErreur);
        Validation::val_formScene($nom, $duree, $fadeIn, $fadeOut, $intensite, $dvueErreur);
        if (!empty($dvueErreur)) {
            echo $twig->render('formScenesModif.html', ['dvueErreur' => $dvueErreur]);
            return;
        }
        echo "test";
        $model = new SceneModel();
        $model->modifierScene($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        echo "test bis";
        $this->AfficheTtScenes();
    }

    public function showListSequence(): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence()
        ]);
         // Call the view
    }

}//fin class
