<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;
use managers\ProcessManager;

class SequenceController {

    private IService $service;

    public function __construct() {
        $this->service = new ServiceSql();
    }
    
    public function showPaginatedSequence($params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $page = $params['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide.']]);
            return;
        }
        

        $sequences = $this->service->getSequencesPaginated($idSpectacle, $offset, $limit);
        $totalSequences = $this->service->getCountSequences($idSpectacle);
        $totalPages = ceil($totalSequences / $limit);


        echo $twig->render('sequence/SequenceList.twig', ['sequences' => $sequences,
                            'idSpectacle' => $idSpectacle,
                            'currentPage' => $page,
                            'totalPages' => $totalPages]);
    }

    public function addSequenceForm($params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide.']]);
            return;
        }

        echo $twig->render('sequence/SequenceAddForm.twig', ['idSpectacle' => $idSpectacle]);
    }

    public function addSequence($params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $name = $_POST['name'] ?? null;
        $date = date('Y-m-d');

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de sequence invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('sequence/SequenceAddForm.twig', ['dVueError' => $dVueError]);
            return;
        }

        $this->service->postSequence($idSpectacle, ['name' => $name, 'dateCreation' => $date, 'dateLastModif' => $date]);
        $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
    }

    public function deleteSequence($params) {

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;

        if (Validation::valType($idSequence, 'int')) {
            $this->service->deleteSequence($idSequence);
        }

        $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
    }

    public function updateSequenceForm($params) {
        global $twig;
        
        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;

        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }
        $sequence = $this->service->getSequenceById($idSequence);

        echo $twig->render('sequence/SequenceUpdateForm.twig', ['sequence' => $sequence, 'idSpectacle' => $idSpectacle]);

    }

    public function updateSequence($params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $_POST['id'] ?? null;
        $name = $_POST['name'] ?? null;
        $dateLastModif = date('Y-m-d');

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de sequence invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('sequence/SequenceUpdateForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }

        $this->service->putSequence($idSequence, ['name' => $name, 'dateLastModif' => $dateLastModif]);
        $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
    }

    public function showDetailSequence($params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;


        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }

        $scenes = $this->service->getScenesBySequence($idSequence);
        $nbScenes = count($scenes);

        echo $twig->render('sequence/SequenceDetail.twig', ['scenes' => $scenes, 'idSpectacle' => $idSpectacle, 'idSequence' => $idSequence, 'nbScenes' => $nbScenes]);
    }

    public function addSceneForm($params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;
        $place = $params['place'] ?? null;

        if (!Validation::valType($idSequence, 'int') || !Validation::valType($place, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }

        $scenes = $this->service->getScenesPaginated($idSpectacle, 0, PHP_INT_MAX);

        echo $twig->render('sequence/SequenceAddSceneForm.twig', ['idSpectacle' => $idSpectacle, 'idSequence' => $idSequence, 'scenes' => $scenes, 'place' => $place]);
    }

    public function addScene($params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;
        $place = $_POST['place'] ?? null;
        $idScene = $_POST['idScene'] ?? null;

        
        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'ID de scène invalide.'; }
        if (!Validation::valType($place, 'int')) { $dVueError[] = 'Place invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
            return;
        }

        $this->service->addSceneToSequence($idSequence, $idScene, $place);

        $this->showDetailSequence(['idSpectacle' => $idSpectacle, 'idSequence' => $idSequence]);
    }

    public function removeScene($params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;
        $idScene = $params['place'] ?? null;

        
        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'ID de scène invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('Error.twig', ['dVueError' => $dVueError]);
            return;
        }

        $this->service->removeSceneFromSequence($idScene);

        $this->showDetailSequence(['idSpectacle' => $idSpectacle, 'idSequence' => $idSequence]);
    }

    public function updateOrder($params) {
        $idSequence = $params['idSequence'];
        $orderedIds = json_decode($_POST['orderedIds'], true);

        if ($orderedIds) {
            $this->service->updateSequenceOrder((int)$idSequence, $orderedIds);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    public function runSequence($params) {

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;

        $pidFile = __DIR__ . '/../thread/sequence.pid';
        $force = isset($_POST['force']) && $_POST['force'] === 'true';
        $processManager = new ProcessManager();

        $currentPid = file_exists($pidFile) ? file_get_contents($pidFile) : null;
        $isRunning = $currentPid;

        

        if ($isRunning && !$force) {
            echo json_encode(['status' => 'conflict']);
            exit;
        }

        if ($isRunning && $force) {
            $processManager->kill($currentPid);
            // On attend un court instant pour libérer le port socket si nécessaire
            usleep(100000);
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $phpPath = str_replace(['httpd.exe', 'php-cgi.exe'], 'php.exe', PHP_BINARY);
            if (!file_exists($phpPath)) {
                $phpPath = 'php'; 
            }
        } else {
            $phpPath = PHP_BINARY;
        }
        $workerPath = realpath(__DIR__ . "/../thread/RunSequences.php");
        $logPath = dirname($workerPath) . DIRECTORY_SEPARATOR . "error.log";

        $command = escapeshellarg($phpPath) . " -d extension=pdo_mysql " . escapeshellarg($workerPath) . " " . escapeshellarg($idSequence) . " > " . escapeshellarg($logPath) . " 2>&1";
        $processManager->runInBackground($command);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    }
}