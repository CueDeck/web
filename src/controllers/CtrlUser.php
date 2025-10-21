<?php
namespace controller;

use Exception;

use config\Validation;

use models\SceneModel;
use models\DeviceModel;
use models\SequenceModel;
use models\ConfigModel;
use models\ChannelModel;

use entities\Device;
use entities\Config;
use entities\Channel;


class CtrlUser
{
    public function __construct()
    {
    }

    public function showDevices(array $params): void
    {
        global $twig;
        $dvueErreur = [];
        $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
        $page = (int)($params['page'] ?? 1);
        $offset = ($page - 1) * $limit;

        try {
            $model = new DeviceModel();
            $channelModel = new ChannelModel();

            $devices = $model->getDevicesByPage($offset, $limit);
            $deviceChannels = [];

            ### Récupérer les channels pour chaque device
            foreach ($devices as $device) {
                $channels = $channelModel->getChannelsByDeviceId($device->getId());
                $deviceChannels[$device->getId()] = count($channels);
            }

            $totalDevices = $model->getNbDevices();
            $totalPages = ceil($totalDevices / $limit);
            echo $twig->render('DeviceView.html', ['devices' => $devices,
                'deviceChannels' => $deviceChannels,
                'dvueErreur' => $dvueErreur,
                'page' => $page,
                'totalPages' => $totalPages]); // Call the view
        } catch (Exception $e) {
            $dvueErreur[] = "Error while retrieving Devices : " . $e->getMessage();
            echo $twig->render('Error.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function deviceSearch(array $params): void
    {
        global $twig;
        $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
        $page = (int)($params['page'] ?? 1);
        $offset = ($page - 1) * $limit;
        $arg = $_POST['device'] ?? null;
        try {
            $model = new DeviceModel();
            $devices = $model->searchDevice($arg);
            //$totalDevices = $model->getNbDevices();
            //$totalPages = ceil($totalDevices / $limit);
            echo $twig->render('DeviceView.html', ['devices' => $devices]); // Call the view
        } catch (Exception $e) {
            $dvueErreur[] = "Error while retrieving Devices : " . $e->getMessage();
            echo $twig->render('Error.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function addDeviceForm(): void
    {
        global $twig;
        echo $twig->render('AddDeviceView.html');
    }

    public function addDevice(): void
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
        $deviceModel->addDevice($device);
        // Ajout du canal
        // Grégoire oublie pas stp
        $this->showDevices(['page' => 1]);
    }

    public function deleteDevice(array $params): void
    {
        $deviceId = isset($params['id']) ? (int)$params['id'] : null;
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

        $this->showDevices(['page' => 1]);
    }

    public function updateDeviceForm(array $params): void
    {
        global $twig;
        $deviceId = $params['id'];
        $model = new DeviceModel();
        echo $twig->render('UpdateDeviceView.html', ['device' => $model->getDeviceById($deviceId)]);
        $deviceModel = new DeviceModel();
        $channelModel = new ChannelModel();
        
        $device = $deviceModel->getDeviceById($deviceId);
        $channels = $channelModel->getChannelsByDeviceId($deviceId);
        
        echo $twig->render('UpdateDeviceView.html', [
            'device' => $device,
            'channels' => $channels
        ]);
    }

    public function updateDevice(array $params): void
    {
        $dvueErreur = [];
        $id = $params['id'];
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
        $model = new DeviceModel();
        $model->updateDevice($device);
        $this->showDevices(['page' => 1]);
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

    public function afficheTtScenes(array $params) {
        global $twig, $limit;

        $page = $params['page'] ?? 1;  
        $offset = ($page - 1) * $limit;

        try {
            $model = new SceneModel();
            $tabScene = $model->getScenesByPage($offset, $limit);
            $totalScenes = $model->getNbScenes();
            $totalPages = ceil($totalScenes / $limit);
            echo $twig->render('listeScenes.html', [
                'tabScene' => $tabScene,
                'page' => $page,
                'totalPages' => $totalPages
            ]);
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la récupération des scènes : " . $e->getMessage();
            echo $twig->render('Error.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function ajouterSceneForm() {
        global $twig;
        
        echo $twig->render('formScenesAdd.html');
    } 

    public function ajouterScene(): void {
        global $twig;
        $dvueErreur = [];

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
        $this->afficheTtScenes(['page' => 1]);
    }

    public function supprimerScenes(): void {
        global $twig;

        $ids = $_POST['ids'];

        try {
            $model = new SceneModel();
            foreach ($ids as $id) {
                $model->supprimerScene( $id );
            }
            $this->afficheTtScenes(['page' => 1]);
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la suppression : " . $e->getMessage();
            echo $twig->render('Error.html', ['dVueError' => $dvueErreur]);
        }
    }

    public function modifierSceneForm(array $params): void {
        global $twig;
        $dvueErreur = [];


        $id = $params['id'];
        Validation::val_idScene($id, $dvueErreur);
        if (!empty($dvueErreur)){
            return;
        }
        $model = new SceneModel();
        $scene = $model->getById($id);

        echo $twig->render('formScenesModif.html', ['dvueErreur' => $dvueErreur, 'scene' => $scene]);
    }

    public function modifierScene(): void {
        global $twig;
        $dvueErreur = [];

        $id = $_POST['id'];
        $nom = $_POST['nom'] ?? null;
        $duree = (int) $_POST['duree'] ?? null;
        $fadeIn = (int) $_POST['fadeIn'] ?? null;
        $fadeOut = (int) $_POST['fadeOut'] ?? null;
        $intensite = (int) $_POST['intensite'] ?? null;
        $date = date('Y-m-d');
        Validation::val_idScene($id, $dvueErreur);
        Validation::val_formScene($nom, $duree, $fadeIn, $fadeOut, $intensite, $dvueErreur);
        if (!empty($dvueErreur)) {
            echo $twig->render('formScenesModif.html', ['dvueErreur' => $dvueErreur]);
            return;
        }
        $model = new SceneModel();
        $model->modifierScene($id, $nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $this->afficheTtScenes(['page' => 1]);
    }

    public function showListSequence(): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence(),
            'dVueError' => $dvueError
        ]);
         // Call the view
    }

    public function showConfig(array $params)
    {
        global $twig;
        $limitConfig = 3;
        $vueError = [];
        $page = (int)($params['page'] ?? 1);
        $offset = ($page - 1) * $limitConfig;

        $idScene = $params['idScene'];

        Validation::val_idScene( $idScene, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        $model = new ConfigModel();
        $config = $model->getConfByIdAndPage($idScene, $limitConfig, $offset);
        $totalConf = $model->getNbConf($idScene);
        $totalPages = ceil($totalConf / $limitConfig);

        echo $twig->render('ConfigView.html', [
            'configurations' => $config,
            'idScene' => $idScene,
            'page' => $page,
            'totalPages' => $totalPages
        ]);
    }

    public function showUpdateConf(array $params)
    {
        global $twig;

        $idScene = $params['idScene'];
        $canal = $params['canal'];

        $vueError = [];

        Validation::val_formConfInteger($canal, $canal, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        echo $twig->render('updateConfView.html', [
            'idScene' => $idScene,
            'canal' => $canal
        ]);
    }

    public function addConfForm(array $params){
        global $twig;

        $idScene = $params['idScene'];

        $vueError = [];

        Validation::val_idScene($idScene, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        echo $twig->render('addConfView.html', ['idScene' => $idScene]);
    }

    public function addConf(array $params){
        global $twig;

        $scene = $params['idScene'];
        $canal = $_POST['canal'];
        $value = $_POST['value'];

        $vueError = [];

        Validation::val_formConfInteger($canal, $value, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->addConf($conf);
        $this->showConfig($params);
    }

    public function updateConf(array $params)
    {
        global $twig;

        $scene = $params['idScene'];
        $canal = $params['canal'];
        $value = $_POST['value'];

        $vueError = [];

        Validation::val_formConf($scene, $canal, $value, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->upDateConf($conf);
        $this->showConfig($params);
    }

    public function supprimerConfig(array $params): void
    {
        global $twig;

        $scene = $params['idScene'];
        $canal = $params['canal'];

        $vueError = [];

        Validation::val_formConfInteger($canal, $canal, $vueError);

        if(!empty($vueError)){
            echo $twig->render('Error.html', ['dVueError' => $vueError]);
            return;
        }

        $confModel = new ConfigModel();
        $confModel->deleteConf($scene, $canal);
        $this->showConfig($params);

    }

    public function goToAddSequence($dVueError): void
    {
        global $twig;
        echo $twig->render('AddSequenceView.html', ['dVueError' => $dVueError] );
         // Call the view
    }

    public function addSequence(array $dvueErreur = []): void
    {
        $name = $_POST['name'];
        $model = new SequenceModel();
        $model->addSequence($name);
        // validation
        $this->showListSequence($dvueErreur);  
    }

}//fin class
