<?php
namespace controller;

use config\Validate;
use Exception;

use config\Validation;

use models\SceneModel;
use models\DeviceModel;
use models\SequenceModel;
use models\ConfigModel;
use models\ChannelModel;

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
        $dVueError = [];
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;
        
        ### Récupérer le nombre de channels et leurs types
        $numChannels = isset($_POST['numChannels']) ? (int)$_POST['numChannels'] : 0;
        $channelTypes = $_POST['channelTypes'] ?? [];
        $channelTechnical = $_POST['channelTechnical'] ?? [];

        var_dump($brand);
        Validation::val_formDevice($model, $brand, $type, $address, $dVueError);
        if(!empty($dVueError)) {
            global $twig;
            echo $twig->render('AddDeviceView.html', ['dVueError' => $dVueError]);
            return;
        }

        ### Créer le device et récupérer son ID
        $deviceModel = new DeviceModel();
        $deviceModel->addDevice($address, $brand, $model, $type);
        $idDevice = $deviceModel->getLastInsertedId();
        
        ### Maintenant valider les channels avec l'ID disponible
        Validation::val_formChannels($numChannels, $channelTypes, $channelTechnical, $dVueError);
        
        ### Créer les channels avec l'ID récupéré
        if ($numChannels > 0 && empty($dVueError)) {
            $channelModel = new ChannelModel();
            for ($i = 1; $i <= $numChannels; $i++) {
                $channelType = $channelTypes[$i-1] ?? 'R'; // Par défaut : Rouge
                $isTechnical = isset($channelTechnical[$i-1]) ? (bool)$channelTechnical[$i-1] : false;
                
                $channelModel->addChannel($idDevice, $i, $channelType, $isTechnical);
            }
        }
        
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
        $dVueError = [];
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

        $deviceModel = new DeviceModel();
        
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
                    $channelModel->updateChannel($id, $i, $channelType, $isTechnical);
                }
                // Sinon, aucune modification nécessaire
            } else {
                // Nouveau channel à ajouter
                $channelModel->addChannel($id, $i, $channelType, $isTechnical);
            }
        }
        
        // Supprimer les channels en trop si le nombre a diminué
        foreach ($existingChannels as $channel) {
            if ($channel->getNumChannel() > $numChannels) {
                $channelModel->deleteChannelByNum($channel->getId(), $channel->getNumChannel());
            }
        }

        $deviceModel->updateDevice($id, $address, $brand, $model, $type);
        $this->showDevices(['page' => 1]);
    }

    /**
     * Swaps the configuration of two channels within the same device.
     *
     * This method retrieves channel data from the POST request, validates the input,
     * and exchanges the type and technical properties between two specified channels
     * of a device. The swap operation is performed by temporarily storing one channel's
     * data while updating both channels through the ChannelModel. If validation fails
     * or channels are not found, appropriate error messages are displayed and the
     * update form is re-rendered.
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
    public function swapChannels(): void
    {
        global $twig;
        $dVueError = [];
        
        $deviceId = isset($_POST['deviceId']) ? (int)$_POST['deviceId'] : null;
        $channel1Num = isset($_POST['channel1']) ? (int)$_POST['channel1'] : null;
        $channel2Num = isset($_POST['channel2']) ? (int)$_POST['channel2'] : null;
        
        // Validation avec la classe Validation
        Validation::val_swapChannels($deviceId, $channel1Num, $channel2Num, $dVueError);
        
        if (!empty($dVueError)) {
            echo $twig->render('UpdateDeviceView.html', ['dVueError' => $dVueError]);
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
                echo $twig->render('UpdateDeviceView.html', ['dVueError' => $dVueError]);
                return;
            }
            
            // Effectuer l'échange
            // Sauvegarder les données du channel1
            $tempType = $channel1->getType();
            $tempIsTechnical = $channel1->getIsTechnical();
            
            // Channel1 prend les données du channel2
            $channelModel->updateChannel($deviceId, $channel1Num, $channel2->getType(), $channel2->getIsTechnical());
            
            // Channel2 prend les données sauvegardées du channel1
            $channelModel->updateChannel($deviceId, $channel2Num, $tempType, $tempIsTechnical);
            
            // Message de succès
            $dVueError[] = "Échange des channels $channel1Num et $channel2Num effectué avec succès.";
            
        } catch (Exception $e) {
            $dVueError[] = "Erreur lors de l'échange des channels : " . $e->getMessage();
        }
        
        $this->updateDeviceForm(['id'=> $deviceId]);
    }

    /**
     * Exports a device configuration to a downloadable JSON file.
     *
     * This method retrieves a device and its associated channels from the database,
     * formats the data into a structured JSON export format, and sends it to the
     * browser as a downloadable file. The export includes device information
     * (model, brand, type, address), all channel configurations, and metadata
     * about the export process. If the device is not found or an error occurs,
     * appropriate error messages are displayed and the user is redirected to
     * the device list.
     *
     * @param array $params An associative array containing the device ID ('id').
     *
     * Global variables used:
     * - HTTP headers are set to force file download with proper JSON formatting.
     *
     * @return void
     */
    public function exportDeviceConfig(array $params): void
    {
        $deviceId = isset($params['id']) ? (int)$params['id'] : null;
        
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
            header('Content-Type: application/json'); // Indique au navigateur qu'il s'agit d'un fichier JSON à télécharger
            header('Content-Disposition: attachment; filename="' . $filename . '"');// Force le téléchargement avec le nom de fichier spécifié
            header('Content-Length: ' . strlen($jsonData));// Indique la taille du contenu (utile pour la progression du téléchargement)
            header('Cache-Control: no-cache, must-revalidate');// Empêche la mise en cache du fichier
            header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');// Date d'expiration dans le passé
            
            // Sortir le JSON
            echo $jsonData;
            exit;
            
        } catch (Exception $e) {
            $dVueError[] = "Erreur lors de l'export : " . $e->getMessage();
            $this->showDevices($dVueError);
        }
    }

    /**
     * Displays a paginated list of all scenes.
     *
     * This method retrieves scenes from the database based on the current page number.
     * It calculates pagination values, fetches the corresponding scenes, and renders
     * them using the Twig template engine. If an error occurs, an error page is displayed.
     *
     * @param array $params An associative array that may contain the current page number ('page').
     *
     * Global variables used:
     * - $twig  : Twig environment used for rendering templates.
     *      
     * @return void
     */
    public function afficheTtScenes(array $params): void {
        global $twig;

        $limit = 10;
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

    /**
     * Displays the form for adding a new scene.
     *
     * This method renders the HTML form that allows users to input data
     * for creating a new scene, using the Twig template engine.
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
    public function ajouterSceneForm(): void {
        global $twig;
        
        echo $twig->render('formScenesAdd.html');
    } 

    /**
     * Handles the submission of the "ScenesAdd" form.
     *
     * This method retrieves form data from the POST request, validates the input,
     * and if valid, adds a new scene to the database through the SceneModel.
     * If validation fails, the form is re-rendered with error messages.
     * Upon successful insertion, it redirects to the first page of the scene list.
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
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
        $model->ajouterScene($nom, $date, $duree, $fadeIn, $fadeOut, $intensite);
        $this->afficheTtScenes(['page' => 1]);
    }


    /**
     * Deletes one or multiple scenes.
     *
     * This method retrieves scene IDs from the POST request and deletes
     * the corresponding records from the database using the SceneModel.
     * After deletion, it refreshes the scene list display.
     * If an error occurs during the process, an error page is rendered.
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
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

    /**
     * Displays the form for editing an existing scene.
     *
     * This method validates the provided scene ID, retrieves the corresponding
     * scene data from the database, and renders the edit form using the Twig
     * template engine. If the ID is invalid, the method stops execution without rendering.
     *
     * @param array $params An associative array containing the scene ID ('id').
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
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


    /**
     * Handles the submission of the "ScenesModif" form.
     *
     * This method retrieves and validates the updated scene data from the POST request.
     * If validation succeeds, the existing scene record is updated in the database
     * using the SceneModel. If validation fails, the edit form is re-rendered
     * with the corresponding error messages. After a successful update,
     * the method redirects to the first page of the scene list.
     *
     * Global variables used:
     * - $twig : Twig environment used for rendering templates.
     *
     * @return void
     */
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

    /**
     * @author Gabriel Chataigner
     * 
     * Displays the list of all sequences.
     *
     * This method retrieves all sequences from the database using the
     * `SequenceModel` and renders the "ListSequenceView.html" template
     * with the retrieved data. It also passes any potential error messages
     * to the view for display.
     *
     * @param array $dvueError Optional array containing error messages to display in the view.
     *
     * @return void
     */
    public function showListSequence(): void
    {
        global $twig;
        $model = new SequenceModel();
         // Call the view
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence()
        ]);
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

        $confModel = new ConfigModel();
        $confModel->addConf($scene, $canal, $value);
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

        $confModel = new ConfigModel();
        $confModel->upDateConf($scene, $canal, $value);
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

    /**
     * @author Gabriel Chataigner
     * 
     * Displays the view for adding a new sequence.
     *
     * This method uses the global Twig instance to render the
     * "AddSequenceView.html" template. It also passes any existing
     * error messages to the view for display.
     *
     * @param array $dVueError Array containing error messages to be shown in the view.
     *
     * @return void
     */
    public function goToAddSequence(): void
    {
        global $twig;
        // Call the view
        echo $twig->render('AddSequenceView.html', [] );
    }

    /**
     * 
     * @author Gabriel Chataigner
     * 
     * Adds a new sequence to the database.
     *
     * This method retrieves the sequence name from the POST request,
     * sanitizes the input to prevent security issues (such as XSS or SQL injection),
     * and then calls the `SequenceModel` to insert the new sequence into the database.
     * After the insertion, it displays the updated list of sequences.
     *
     * @param array $dvueErreur Optional array of errors to be displayed in the view.
     *
     * @return void
     */
    public function addSequence(): void
    {
        global $twig;

        $dvueErreur = [];
        $name = $_POST['name'];
        VALIDATION::sanitize($name, 'string', $dvueErreur);
        if (!empty($dvueErreur)) {
            echo $twig->render('Error.html', ['dVueError' => $dvueErreur]);
            return;
        }

        $model = new SequenceModel();
        $model->addSequence($name);
        // call the view
        $this->showListSequence();  
    }

}//fin class
