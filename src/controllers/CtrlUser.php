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
        session_start();
    }

    public function showDevices(array $dvueErreur = []): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', ['devices' => $model->getAllDevices()]); // Call the view
    }

    public function addDeviceForm(array $dvueErreur = []): void
    {
        global $twig;
        echo $twig->render('AddDeviceView.html');
    }

    public function addDevice(array $dvueErreur = []): void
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

    public function deleteDevice(array $dvueErreur = []): void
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

    public function updateDeviceForm(array $params): void
    {
        global $twig;
        $deviceId = $params['id'];
        $model = new DeviceModel();
        echo $twig->render('UpdateDeviceView.html', ['device' => $model->getDeviceById($deviceId)]);
    }

    public function updateDevice(array $dvueErreur = []): void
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

    public function afficheTtScenes() {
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
                'page' => $page,
                'totalPages' => $totalPages
            ]);
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la récupération des scènes : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
        }
    }

    public function ajouterSceneForm() {
        global $twig;
        
        echo $twig->render('formScenesAdd.html', ['dvueErreur' => []]);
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
        $this->afficheTtScenes();
    }

    public function supprimerScenes(array $dvueErreur = []): void {
        global $twig;

        $ids = $_POST['ids'];

        try {
            $model = new SceneModel();
            foreach ($ids as $id) {
                $model->supprimerScene( $id );
            }
            $this->afficheTtScenes();
        } catch (Exception $e) {
            $dvueErreur[] = "Erreur lors de la suppression : " . $e->getMessage();
            echo $twig->render('erreur.html', ['dvueErreur' => $dvueErreur]);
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
        $this->afficheTtScenes();
    }

    /**
     * 
     */
    public function showListSequence(array $dvueError = []): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence(),
            'dVueError' => $dvueError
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

    public function addConfForm(array $vueError = []){
        global $twig;
        echo $twig->render('addConfView.html');
    }

    public function addConf(array $vueError = []){
        global $twig;

        $scene = $_POST['scene'];
        $canal = $_POST['canal'];
        $value = $_POST['value'];

        try {
            $cVueError = [];
            Validation::val_formConf($scene, $canal, $value, $cVueError);
        }
        catch (Exception $e){
            $cVueError[] = $e->getMessage();
            echo $twig->render('addConfView.html', ['dVueError' => $cVueError]);
            return;
        }

        $conf = new Config($scene, $canal, $value);
        $confModel = new ConfigModel();
        $confModel->addConf($conf);
        $this->showConfig();
    }

    public function supprimerConfig(array $params): void
    {
        $scene = $params['id'] ?? null;
        $confModel = new ConfigModel();
        $confModel->deleteConf($scene);
        $this->showConfig();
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
