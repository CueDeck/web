<?php
namespace controllers;

use config\Validation;
use services\IService;
use services\ServiceSql;

class SpectacleController {
    
    private IService $service;

    public function __construct() {
        $this->service = new ServiceSql();
    }

    public function showSpectacleList() {
        global $twig;

        $spectacles = $this->service->getAllSpectacles();

        echo $twig->render('spectacle/SpectaclesList.twig', ['spectacles' => $spectacles]);
    }

    public function addSpectacleForm() {
        global $twig;
        echo $twig->render('spectacle/SpectacleAddForm.twig');
    }

    public function addSpectacle() {
        global $twig;
        $dVueError = [];

        $name = $_POST['name'] ?? null;

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de spectacle invalide.'; }
        if (!empty($dVueError)) {
            echo $twig->render('spectacle/SpectacleAddForm.twig', ['dVueError' => $dVueError]);
            return;
        }

        $this->service->postSpectacle($name);

        $this->showSpectacleList();
    }

    public function deleteSpectacle(array $params) {
        $idSpectacle = $params['idSpectacle'] ?? null;

        if (Validation::valType($idSpectacle, 'int')) {
            $this->service->deleteSpectacle($idSpectacle);
        }

        $this->showSpectacleList();
    }

    public function updateSpectacleForm(array $params) {
        global $twig;
        
        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        $spectacle = $this->service->getSpectacleById($idSpectacle);

        echo $twig->render('spectacle/SpectacleUpdateForm.twig', ['spectacle' => $spectacle]);
    }

    public function updateSpectacle() {
        global $twig;
        $dVueError = [];

        $idSpectacle = $_POST['id'] ?? null;
        $name = $_POST['name'] ?? null;

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de spectacle invalide.'; }
        if (!empty($dVueError)) {
            $spectacle = $this->service->getSpectacleById($idSpectacle);
            echo $twig->render('spectacle/SpectacleUpdateForm.twig', ['dVueError' => $dVueError, 'spectacle' => $spectacle]);
            return;
        }

        $this->service->putSpectacle($idSpectacle, $name);

        $this->showSpectacleList();
    }

    public function showFixtureSpectacle(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }

        $fixtures = $this->service->getFixturesBySpectacle($idSpectacle);

        echo $twig->render('fixture/SpectacleFixturesList.twig', ['fixtures' => $fixtures, 'idSpectacle' => $idSpectacle]);
    }

    public function addFixtureForm(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        $fixtures = $this->service->getFixturePaginated(0, PHP_INT_MAX);

        foreach($fixtures as $fixture) {
            $modes[$fixture->getId()] = $this->service->getAllModesByFixture($fixture->getId());
        }
        
        echo $twig->render('fixture/SpectacleFixtureAddForm.twig', ['idSpectacle' => $idSpectacle, 'fixtures' => $fixtures, 'modes' => $modes ]);
    }

    public function addFixture(array $params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idMode = $_POST['idMode'] ?? null;
        $address = $_POST['address'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idMode, 'int')) { $dVueError[] = 'Identifiant de mode invalide.'; }
        if (!Validation::valType($address, 'int')) { $dVueError[] = 'Adresse invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('fixture/SpectacleFixtureAddForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }

        $this->service->postFixtureToSpectacle($idSpectacle, $idMode, $address);

        $this->showFixtureSpectacle(['idSpectacle' => $idSpectacle]);
    }

    public function deleteFixture(array $params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idFixture = $params['idFixture'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de mode invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('fixture/SpectacleFixturesList.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }

        $this->service->deleteFixtureFromSpectacle($idFixture);

        $this->showFixtureSpectacle(['idSpectacle' => $idSpectacle]);
    }

    public function showSpectacleFixtureConfig(array $params) {
        global $twig;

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

        $fixtureConfig = $this->service->getFixtureConfig($idFixture);

        echo $twig->render('fixture/SpectacleFixtureConfig.twig', ['fixtureConfig' => $fixtureConfig, 'idSpectacle' => $idSpectacle, 'idFixture' => $idFixture]);
    }
}