<?php
namespace controller;

use config\Validate;
use Exception;

use config\Validation;

use models\SceneModel;
use models\DeviceModel;
use models\SequenceModel;
use models\ConfigModel;

use entities\Device;
use entities\Config;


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
            $devices = $model->getDevicesByPage($offset, $limit);
            $totalDevices = $model->getNbDevices();
            $totalPages = ceil($totalDevices / $limit);
            echo $twig->render('DeviceView.html', ['devices' => $devices
                , 'dvueErreur' => $dvueErreur,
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

        Validation::val_formDevice($model, $brand, $type, $address, $dvueErreur);
        if(!empty($dvueErreur)) {
            global $twig;
            echo $twig->render('AddDeviceView.html', ['dVueError' => $dvueErreur]);
            return;
        }

        $device = new Device($id, $address, $brand, $model, $type);
        $deviceModel = new DeviceModel();
        $deviceModel->addDevice($device);
        // Ajout du canal
        // Grégoire oublie pas stp
        $this->showDevices(['page' => 1]);
    }

    public function deleteDevice(array $params): void
    {
        $deviceId = isset($params['id']) ? (int)$params['id'] : null;
        if ($deviceId === null) {
            $dvueErreur[] = "Invalid device ID.";
            global $twig;
            echo $twig->render('Error.html', ['dVueError' => $dvueErreur]);
            return;
        }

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
    }

    public function updateDevice(array $params): void
    {
        $dvueErreur = [];
        $id = $params['id'];
        $model = $_POST['model'];
        $brand = $_POST['brand'];
        $type = $_POST['type'] ?? NULL;
        $address = isset($_POST['address']) ? (int)$_POST['address'] : NULL;

        Validation::val_formDevice($model, $brand, $type, $address, $dvueErreur);
        if(!empty($dvueErreur)) {
            global $twig;
            echo $twig->render('UpdateDeviceView.html', ['dVueError' => $dvueErreur]);
            return;
        }

        $device = new Device($id, $address, $brand, $model, $type);
        $model = new DeviceModel();
        $model->updateDevice($device);
        $this->showDevices(['page' => 1]);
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
    public function showListSequence(array $dvueError = []): void
    {
        global $twig;
        $model = new SequenceModel();
         // Call the view
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence(),
            'dVueError' => $dvueError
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
    public function goToAddSequence($dVueError): void
    {
        global $twig;
        // Call the view
        echo $twig->render('AddSequenceView.html', ['dVueError' => $dVueError] );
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
    public function addSequence(array $dvueErreur = []): void
    {
        $name = $_POST['name'];
        $name = Validate::sanitize($name, 'string');
        $model = new SequenceModel();
        $model->addSequence($name);
        // call the view
        $this->showListSequence($dvueErreur);  
    }

}//fin class
