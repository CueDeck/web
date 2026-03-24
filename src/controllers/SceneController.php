<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;
use services\ServiceApi;
use managers\ProcessManager;

class SceneController
{

    private IService $service;
    private const SPECTACLE_LIST_VIEW = 'spectacle/SpectaclesList.twig';
    private const INVALID_ID_SPECTACLE = "Invalid id show.";
    private const INVALID_ID_SCENE = "Invalid id scene.";


    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function showPaginatedScene(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        // read flash from session (PRG support)
        $flash = [];
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
        }
        $page = $params['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => [self::INVALID_ID_SPECTACLE]]);
            return;
        }

        $scenes = $this->service->getScenesPaginated($idSpectacle, $offset, $limit);
        $totalScenes = $this->service->getCountScenes($idSpectacle);
        $totalPages = ceil($totalScenes / $limit);


        echo $twig->render('scene/SceneList.twig', [
            'scenes' => $scenes,
            'idSpectacle' => $idSpectacle,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'flash' => $flash,
        ]);

    }

    public function addSceneForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render(self::SPECTACLE_LIST_VIEW, ['dVueError' => [self::INVALID_ID_SPECTACLE]]);
            return;
        }

        echo $twig->render('scene/SceneAddForm.twig', ['idSpectacle' => $idSpectacle]);
    }

    public function addScene(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $name = $_POST['name'] ?? null;
        $time = $_POST['time'] ?? null;
        $fadeIn = $_POST['fadeIn'] ?? null;
        $fadeOut = $_POST['fadeOut'] ?? null;
        $intensity = $_POST['intensity'] ?? null;
        $date = date('Y-m-d');

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de scène invalide.'; }
        if (!Validation::valType($time, 'string')) { $dVueError[] = 'Durée de scène invalide.'; }
        if (!Validation::valType($fadeIn, 'int')) { $dVueError[] = 'Fade In invalide.'; }
        if (!Validation::valType($fadeOut, 'int')) { $dVueError[] = 'Fade Out invalide.'; }
        if (!Validation::valType($intensity, 'int')) { $dVueError[] = 'Intensité invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneAddForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
            ]);
            return;
        }

        $this->service->postScene($idSpectacle, [
            'name' => $name,
            'time' => $time,
            'fadeIn' => $fadeIn,
            'fadeOut' => $fadeOut,
            'intensity' => $intensity,
            'date' => $date,
        ]);

        session_start();
        $_SESSION['flash'] = ['success' => 'Scène ajoutée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/showPaginatedScene');
        exit;
    }

    public function deleteScene(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneList.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }
        $this->service->deleteScene($idScene);
        session_start();
        $_SESSION['flash'] = ['success' => 'Scène supprimée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/showPaginatedScene');
        exit;
    }

    public function showDetailScene(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if(!empty($dVueError)) {
            echo $twig->render(self::SPECTACLE_LIST_VIEW, ['dVueError' => $dVueError]);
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

        $detailScene = $this->service->getDetailScene($idScene);
        echo $twig->render('scene/SceneDetail.twig', [
            'detailScene' => $detailScene,
            'idSpectacle' => $idSpectacle,
            'idScene' => $idScene,
            'showLogOnStart' => true,
            'flash' => $flash,
        ]);
    }

    public function addFixtureForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if (!empty($dVueError)) {
            echo $twig->render(self::SPECTACLE_LIST_VIEW, ['dVueError' => $dVueError]);
            return;
        }

        $fixture = $this->service->getFixtureNotInScene($idScene, $idSpectacle);

        echo $twig->render('scene/SceneAddFixtureForm.twig', [
            'fixtures' => $fixture,
            'idSpectacle' => $idSpectacle,
            'idScene' => $idScene,
        ]);
    }

    public function addFixture(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $elem = $_POST['idFixture'] ?? null;
        if ($elem !== null ) {
            $elem = explode('-', $elem);
            $idFixture = (int)$elem[0];
            $idMode = (int)$elem[1];
        }

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de projecteur invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneAddFixtureForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
                'idScene' => $idScene,
            ]);
            return;
        }
        $this->service->postFixtureToScene($idScene, $idFixture, $idMode);
        session_start();
        $_SESSION['flash'] = ['success' => 'Fixture ajoutée à la scène.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/change/showDetailScene/' . $idScene);
        exit;
    }

    public function saveConfig(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $configs = $_POST['config'] ?? [];

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if (empty($configs) || !is_array($configs)) {
            $dVueError[] ='Aucune donnée valide reçue.';
        }


        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneDetail.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
                'idScene' => $idScene,
            ]);
            return;
        }
        $this->service->updateConfig($idScene, $configs);
        session_start();
        $_SESSION['flash'] = ['success' => 'Configuration enregistrée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/change/showDetailScene/' . $idScene);
        exit;
    }

    public function updateSceneForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        $oldScene = $this->service->getSceneById($idScene);

        echo $twig->render('scene/SceneUpdateForm.twig', [
            'idScene' => $idScene,
            'idSpectacle' => $idSpectacle,
            'oldScene' => $oldScene,
        ]);
    }

    public function updateScene(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $name = $_POST['name'] ?? null;
        $time = $_POST['time'] ?? null;
        $fadeIn = $_POST['fadeIn'] ?? null;
        $fadeOut = $_POST['fadeOut'] ?? null;
        $intensity = $_POST['intensity'] ?? null;
        $date = date('Y-m-d');

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scene invalide'; }
        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de scène invalide.'; }
        if (!Validation::valType($time, 'string')) { $dVueError[] = 'Durée de scène invalide.'; }
        if (!Validation::valType($fadeIn, 'int')) { $dVueError[] = 'Fade In invalide.'; }
        if (!Validation::valType($fadeOut, 'int')) { $dVueError[] = 'Fade Out invalide.'; }
        if (!Validation::valType($intensity, 'int')) { $dVueError[] = 'Intensité invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneUpdateForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
            ]);
            return;
        }

        $this->service->updateScene($idScene, [
            'name' => $name,
            'time' => $time,
            'fadeIn' => $fadeIn,
            'fadeOut' => $fadeOut,
            'intensity' => $intensity,
            'date' => $date,
        ]);

        session_start();
        $_SESSION['flash'] = ['success' => 'Scène modifiée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/showPaginatedScene');
        exit;

    }

    public function runScene(array $params)
    {
        $idScene = $params['idScene'] ?? null;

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
        $processManager->luch('RunScene.php', $idScene);

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    }

    /**
     * Render a log page for the running scene.
     */
    public function showLog(array $params)
    {
        global $twig;
        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        echo $twig->render('scene/SceneLog.twig', [
            'idSpectacle' => $idSpectacle,
            'idScene' => $idScene,
        ]);
    }

    /**
     * Return the current thread log content as JSON. Polled by the log page.
     */
    public function getLogContent()
    {
        $logFile = __DIR__ . '/../threads/error.log';
        $content = '';
        if (file_exists($logFile)) {
            $content = file_get_contents($logFile);
        } else {
            $content = "(No log file found: $logFile)";
        }

        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'log' => $content]);
        exit;
    }

    // Compatibility wrappers matching routed action names
    public function log(array $params)
    {
        $this->showLog($params);
    }

    public function logContent(array $params)
    {
        $this->getLogContent($params);
    }

    public function removeFixtureForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        var_dump($idSpectacle, $idScene);

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if (!empty($dVueError)) {
            echo $twig->render(self::SPECTACLE_LIST_VIEW, ['dVueError' => $dVueError]);
            return;
        }

        $fixture = $this->service->getFixtureInScene($idScene);

        echo $twig->render('scene/SceneRemoveFixtureForm.twig', [
            'fixtures' => $fixture,
            'idSpectacle' => $idSpectacle,
            'idScene' => $idScene,
        ]);
    }

    public function removeFixture(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $elem = $_POST['idFixture'] ?? null;
        if ($elem !== null ) {
            $elem = explode('-', $elem);
            $idFixture = (int)$elem[0];
        }

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = self::INVALID_ID_SPECTACLE; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = self::INVALID_ID_SCENE; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de projecteur invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneRemoveFixtureForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
                'idScene' => $idScene,
            ]);
            return;
        }
        $this->service->removeFixtureFromScene($idScene, $idFixture);
        session_start();
        $_SESSION['flash'] = ['success' => 'Fixture retirée de la scène.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/scene/change/showDetailScene/' . $idScene);
        exit;

    }


        
}
