<?php
namespace controller;

use Exception;
use PDOException;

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
                case 'showConfig':
                    $this->showConfigById($dvueErreur);
                    break;
                case 'addConfForm':
                    $this->addConfForm($dvueErreur);
                    break;
                case 'validationFormConf':
                    $this->addConf($dvueErreur);
                    break;
                case 'supprimerConfig':
                    $this->supprimerConfig($dvueErreur);
                    break;
                case 'updateConfForm':
                    $this->showUpdateConf($dvueErreur);
                    break;
                case 'UpdateConf' :
                    $this->updateConf($dvueErreur);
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

    private function showDevices(array $dvueErreur = []): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', ['devices' => $model->getAllDevices()]); // Call the view
    }

    private function addDeviceForm(array $dvueErreur = []): void
    {
        global $twig;
        echo $twig->render('AddDeviceView.html');
    }

    private function addDevice(array $dvueErreur = []): void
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
        $idDevice = $deviceModel->addDevice($device);
        // Ajout du canal
        // Grégoire oublie pas stp
        $this->showDevices();
    }

    private function deleteDevice(array $dvueErreur = []): void
    {
        $deviceId = isset($_REQUEST['deviceId']) ? (int)$_REQUEST['deviceId'] : null;
        if ($deviceId === null) {
            $dvueErreur[] = "Invalid device ID.";
            global $twig;
            echo $twig->render('Error.html', ['dVueError' => $dvueErreur]);
            return;
        }

        $deviceModel = new DeviceModel();
        $deviceModel->deleteDevice($deviceId);

        $this->showDevices();
    }

    private function updateDeviceForm(int $deviceId, array $dvueErreur = []): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('UpdateDeviceView.html', ['device' => $model->getDeviceById($deviceId)]);
    }

    private function updateDevice(array $dvueErreur = []): void
    {
        $id = $_REQUEST['deviceId'];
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
        $this->showDevices();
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
        Validation::val_idScene($id, $dvueErreur);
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
        Validation::val_idScene($id, $dvueErreur);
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

    /**
     * 
     */
    public function showListSequence(): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence()
        ]);
         // Call the view
    }

    private function showConfigById(array $vueError = [])
    {
        global $twig, $limitConfig;

        $page = (int)($_GET['page'] ?? 1);
        $offset = ($page - 1) * $limitConfig;

        $idScene = $_GET['idScene'];

        try {
            Validation::val_idScene($idScene, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('ConfigView.html', ['dVueError' => $vueError]);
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

    private function showUpdateConf(array $vueError = [])
    {
        global $twig;

        $idScene = $_REQUEST['idScene'];
        $canal = $_REQUEST['canal'];

        try {
            Validation::val_formConfInteger($idScene, $canal, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('updateConfView.html', ['dVueError' => $vueError]);
            return;
        }

        echo $twig->render('updateConfView.html', [
            'idScene' => $idScene,
            'canal' => $canal
        ]);
    }

    private function addConfForm(array $vueError = []){
        global $twig;

        $idScene = $_GET['idScene'];

        try {
            Validation::val_idScene($idScene, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('ConfigView.html', ['dVueError' => $vueError]);
            return;
        }

        echo $twig->render('addConfView.html', ['idScene' => $idScene]);
    }

    private function addConf(array $vueError = []){
        global $twig;

        $scene = $_REQUEST['idScene'];
        $canal = $_POST['canal'];
        $value = $_POST['value'];

        try {
            Validation::val_formConfInteger($canal, $value, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('addConfView.html', ['dVueError' => $vueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->addConf($conf);
        $this->showConfigById();
    }

    private function updateConf(array $vueError = [])
    {
        global $twig;

        $scene = $_REQUEST['idScene'];
        $canal = $_REQUEST['canal'];
        $value = $_POST['value'];

        try{
            Validation::val_formConf($scene, $canal, $value, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('updateConfView.html', ['dVueError' => $vueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->upDateConf($conf);
        $this->showConfigById();
    }

    private function supprimerConfig(array $vueError = [])
    {
        global $twig;

        $scene = $_REQUEST['idScene'];
        $canal = $_REQUEST['canal'];

        try {
            Validation::val_formConfInteger($canal, $scene, $vueError);
        }
        catch (Exception $e){
            $vueError[] = $e->getMessage();
            echo $twig->render('ConfigView.html', ['dVueError' => $vueError]);
            return;
        }

        $confModel = new ConfigModel();
        $confModel->deleteConf($scene, $canal);
        $this->showConfigById();
    }

}//fin class
