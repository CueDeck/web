<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;
use services\ServiceApi;
use managers\ProcessManager;

class SpectacleController
{

    private IService $service;

    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function showSpectacleList(array $params = [])
    {
        global $twig;

        $limit = 20;
        $page = $params['page'] ?? 1;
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

        $spectacles = $this->service->getAllSpectacles($offset, $limit);
        $totalSpectacles = $this->service->getCountSpectacles();
        $totalPages = ceil($totalSpectacles / $limit);

        echo $twig->render('spectacle/SpectaclesList.twig', [
            'spectacles' => $spectacles,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'flash' => $flash,
        ]);
    }

    public function addSpectacleForm()
    {
        global $twig;
        echo $twig->render('spectacle/SpectacleAddForm.twig');
    }

    public function addSpectacle()
    {
        global $twig;
        $dVueError = [];

        $name = $_POST['name'] ?? null;

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de spectacle invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('spectacle/SpectacleAddForm.twig', ['dVueError' => $dVueError]);
            return;
        }

        $this->service->postSpectacle($name);
        session_start();
        $_SESSION['flash'] = ['success' => 'Spectacle ajouté.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/showSpectacleList');
        exit;
    }

    public function deleteSpectacle(array $params)
    {
        $idSpectacle = $params['idSpectacle'] ?? null;

        if (Validation::valType($idSpectacle, 'int')) {
            $this->service->deleteSpectacle($idSpectacle);
        }
        session_start();
        $_SESSION['flash'] = ['success' => 'Spectacle supprimé.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/showSpectacleList');
        exit;
    }

    public function updateSpectacleForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        $spectacle = $this->service->getSpectacleById($idSpectacle);

        echo $twig->render('spectacle/SpectacleUpdateForm.twig', ['spectacle' => $spectacle]);
    }

    public function updateSpectacle()
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $_POST['id'] ?? null;
        $name = $_POST['name'] ?? null;

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de spectacle invalide.'; }
        if (!empty($dVueError)) {
            $spectacle = $this->service->getSpectacleById($idSpectacle);
            echo $twig->render('spectacle/SpectacleUpdateForm.twig', [
                'dVueError' => $dVueError,
                'spectacle' => $spectacle,
            ]);
            return;
        }

        $this->service->putSpectacle($idSpectacle, $name);
        session_start();
        $_SESSION['flash'] = ['success' => 'Spectacle modifié.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/showSpectacleList');
        exit;
    }

    public function showFixtureSpectacle(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }

        $fixtures = $this->service->getFixturesBySpectacle($idSpectacle);

        echo $twig->render('fixture/SpectacleFixturesList.twig', [
            'fixtures' => $fixtures,
            'idSpectacle' => $idSpectacle,
        ]);
    }

    public function addFixtureForm(array $params)
    {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        $fixtures = $this->service->getFixturePaginated(0, 1000);

        foreach($fixtures as $fixture) {
            $modes[$fixture->getId()] = $this->service->getAllModesByFixture($fixture->getId());
        }

        echo $twig->render('fixture/SpectacleFixtureAddForm.twig', [
            'idSpectacle' => $idSpectacle,
            'fixtures' => $fixtures,
            'modes' => $modes,
        ]);
    }

    public function addFixture(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idMode = $_POST['idMode'] ?? null;
        $address = $_POST['address'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idMode, 'int')) { $dVueError[] = 'Identifiant de mode invalide.'; }
        if (!Validation::valType($address, 'int')) { $dVueError[] = 'Adresse invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('fixture/SpectacleFixtureAddForm.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
            ]);
            return;
        }

        $this->service->postFixtureToSpectacle($idSpectacle, $idMode, $address);
        session_start();
        $_SESSION['flash'] = ['success' => 'Fixture ajoutée au spectacle.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/fixture/showFixtureSpectacle');
        exit;
    }

    public function deleteFixture(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idFixture = $params['idFixture'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de mode invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('fixture/SpectacleFixturesList.twig', [
                'dVueError' => $dVueError,
                'idSpectacle' => $idSpectacle,
            ]);
            return;
        }

        $this->service->deleteFixtureFromSpectacle($idFixture);
        session_start();
        $_SESSION['flash'] = ['success' => 'Fixture supprimée du spectacle.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/fixture/showFixtureSpectacle');
        exit;
    }

    public function runSpectacle(array $params)
    {
        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }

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
            // On attend un court instant pour libérer le port socket si nécessaire
            usleep(100000);
        }

            $processManager->luch('RunSpectacle.php', $idSpectacle);

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    }

    public function updateOrder($params)
    {
        $idSpectacle = $params['idSpectacle'];
        $orderedIds = json_decode($_POST['orderedIds'], true);

        if ($orderedIds) {
            $this->service->updateSpectacleOrder((int)$idSpectacle, $orderedIds);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    public function showSpectacleFixtureConfig(array $params)
    {
        global $twig;

        //var_dump($this->service->getValuesConfigSpectacleFixture(19));  

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idFixture = $params['idFixture'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        if (!Validation::valType($idFixture, 'int')) {
            $this->showFixtureSpectacle(['idSpectacle' => $idSpectacle]);
            return;
        }

        $fixtureConfig = $this->service->getFixtureSpectacleConfig($idFixture);

        echo $twig->render('fixture/SpectacleFixtureConfig.twig', [
            'fixtureConfig' => $fixtureConfig,
            'idSpectacle' => $idSpectacle,
            'idFixture' => $idFixture,
        ]);
    }

    public function updateSpectacleFixtureConfig(array $params)
    {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idSpectacleFixture = $params['idFixture'] ?? null;
        $configs = $_POST['config'] ?? null;

        if (!Validation::valType($idSpectacleFixture, 'int')) { $dVueError[] = 'Identifiant de fixture invalide.'; }
        if (!is_array($configs)) { $dVueError[] = 'Configurations invalides.'; }

        if (!empty($dVueError)) {
            $fixtureConfig = $this->service->getFixtureSpectacleConfig($idSpectacleFixture);
            echo $twig->render('fixture/SpectacleFixtureConfig.twig', [
                'dVueError' => $dVueError,
                'fixtureConfig' => $fixtureConfig,
                'idFixture' => $idSpectacleFixture,
            ]);
            return;
        }

        $this->service->putFixtureConfig($idSpectacleFixture, $configs);
        session_start();
        $_SESSION['flash'] = ['success' => 'Configuration enregistrée.'];
        header('Location: ' . $GLOBALS['path'] . '/user/spectacle/' . $idSpectacle . '/fixture/showSpectacleFixtureConfig/' . $idSpectacleFixture);
        exit;
    }

    public function runFixtureTest(array $params)
    {
        $idSpectacleFixture = $params['idFixture'] ?? null;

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

        $host = $this->service->getHost();
        if ($host === '') {
            echo json_encode(['status' => 'error', 'message' => 'Host not configured']);
            exit;
        }
        $processManager->runFixture($idSpectacleFixture, $host);

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;

    }
}
