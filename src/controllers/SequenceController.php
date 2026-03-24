<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;
use services\ServiceApi;
use managers\ProcessManager;

class SequenceController
{

    private IService $service;

    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function showPaginatedSequence($params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $page = $params['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // read flash from session (PRG support)
        $flash = [];
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
        }

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', [
                'dVueError' => ['Identifiant de spectacle invalide.'],
            ]);
            return;
        }


        $sequences = $this->service->getSequencesPaginated($idSpectacle, $offset, $limit);
        $totalSequences = $this->service->getCountSequences($idSpectacle);
        $totalPages = ceil($totalSequences / $limit);

        echo $twig->render('sequence/SequenceList.twig', [
            'sequences' => $sequences,
            'idSpectacle' => $idSpectacle,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'flash' => $flash,
        ]);
    }

    public function addSequenceForm($params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', [
                'dVueError' => ['Identifiant de spectacle invalide.'],
            ]);
            return;
        }

        echo $twig->render('sequence/SequenceAddForm.twig', ['idSpectacle' => $idSpectacle]);
    }

    public function addSequence($params)
    {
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

        $this->service->postSequence($idSpectacle, [
            'name' => $name,
            'dateCreation' => $date,
            'dateLastModif' => $date,
        ]);
        // PRG: redirect to sequence list
        session_start();
        $_SESSION['flash'] = ['success' => 'Sequence ajoutée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/sequence/showPaginatedSequence');
        exit;
    }

    public function deleteSequence($params)
    {

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;

        if (Validation::valType($idSequence, 'int')) {
            $this->service->deleteSequence($idSequence);
        }

        session_start();
        $_SESSION['flash'] = ['success' => 'Sequence supprimée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/sequence/showPaginatedSequence');
        exit;
    }

    public function updateSequenceForm($params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;

        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }
        $sequence = $this->service->getSequenceById($idSequence);

        echo $twig->render('sequence/SequenceUpdateForm.twig', [
            'sequence' => $sequence,
            'idSpectacle' => $idSpectacle,
        ]);

    }

    public function updateSequence($params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $_POST['id'] ?? null;
        $name = $_POST['name'] ?? null;
        $dateLastModif = date('Y-m-d');

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de sequence invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('sequence/SequenceUpdateForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
            ]);
            return;
        }

        $this->service->putSequence($idSequence, ['name' => $name, 'dateLastModif' => $dateLastModif]);
        session_start();
        $_SESSION['flash'] = ['success' => 'Sequence modifiée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/sequence/showPaginatedSequence');
        exit;
    }

    public function showDetailSequence($params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;


        if (!Validation::valType($idSequence, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }

        // read flash from session (PRG support)
        $flash = [];
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
        }

        $scenes = $this->service->getScenesBySequence($idSequence);
        $nbScenes = count($scenes);

        echo $twig->render('sequence/SequenceDetail.twig', [
            'scenes' => $scenes,
            'idSpectacle' => $idSpectacle,
            'idSequence' => $idSequence,
            'nbScenes' => $nbScenes,
            'flash' => $flash,
        ]);
    }

    public function addSceneForm($params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSequence = $params['idSequence'] ?? null;
        $place = $params['place'] ?? null;

        if (!Validation::valType($idSequence, 'int') || !Validation::valType($place, 'int')) {
            $this->showPaginatedSequence(['idSpectacle' => $idSpectacle]);
            return;
        }

        $scenes = $this->service->getScenesPaginated($idSpectacle, 0, 1000);

        echo $twig->render('sequence/SequenceAddSceneForm.twig', [
            'idSpectacle' => $idSpectacle,
            'idSequence' => $idSequence,
            'scenes' => $scenes,
            'place' => $place,
        ]);
    }

    public function addScene($params)
    {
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
        session_start();
        $_SESSION['flash'] = ['success' => 'Scène ajoutée à la séquence.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/sequence/change/showDetailSequence/' . $idSequence);
        exit;
    }

    public function removeScene($params)
    {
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
        session_start();
        $_SESSION['flash'] = ['success' => 'Scène supprimée de la séquence.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/sequence/change/showDetailSequence/' . $idSequence);
        exit;
    }

    public function updateOrder($params)
    {
        $idSequence = $params['idSequence'];
        $orderedIds = json_decode($_POST['orderedIds'], true);

        if ($orderedIds) {
            $this->service->updateSequenceOrder((int)$idSequence, $orderedIds);
            echo json_encode(['status' => 'success']);
        } else
        {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    public function runSequence($params)
    {

        $idSequence = $params['idSequence'] ?? null;

        $pidFile = __DIR__ . '/../threads/thread.pid';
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
            unlink($pidFile);
            // On attend un court instant pour libérer le port socket si nécessaire
            usleep(100000);
        }

        $processManager->luch('RunSequence.php', $idSequence);

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    }
}
