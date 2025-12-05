<?php
namespace controllers;

use config\Validation;
use managers\SpectacleManager;
use managers\FixtureManager;

class SpectacleController {
    
    public function showSpectacleList() {
        global $twig;

        $manager = new SpectacleManager();
        $spectacles = $manager->getAllSpectacles();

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

        $manager = new SpectacleManager();
        $manager->postSpectacle($name);

        $this->showSpectacleList();
    }

    public function deleteSpectacle(array $params) {
        $idSpectacle = $params['idSpectacle'] ?? null;

        if (Validation::valType($idSpectacle, 'int')) {
            $manager = new SpectacleManager();
            $manager->deleteSpectacle($idSpectacle);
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
        $manager = new SpectacleManager();
        $spectacle = $manager->getSpectacleById($idSpectacle);

        echo $twig->render('spectacle/SpectacleUpdateForm.twig', ['spectacle' => $spectacle]);
    }

    public function updateSpectacle() {
        global $twig;
        $dVueError = [];

        $idSpectacle = $_POST['id'] ?? null;
        $name = $_POST['name'] ?? null;

        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de spectacle invalide.'; }
        if (!empty($dVueError)) {
            $manager = new SpectacleManager();
            $spectacle = $manager->getSpectacleById($idSpectacle);
            echo $twig->render('spectacle/SpectacleUpdateForm.twig', ['dVueError' => $dVueError, 'spectacle' => $spectacle]);
            return;
        }

        $manager = new SpectacleManager();
        $manager->putSpectacle($idSpectacle, $name);

        $this->showSpectacleList();
    }

    public function showFixtureSpectacle(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }

        $manager = new SpectacleManager();
        $fixtures = $manager->getFixturesBySpectacleId($idSpectacle);

        echo $twig->render('fixture/SpectacleFixturesList.twig', ['fixtures' => $fixtures, 'idSpectacle' => $idSpectacle]);
    }

    public function addFixtureForm(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            $this->showSpectacleList();
            return;
        }
        $fmanager = new FixtureManager();
        $fixtures = $fmanager->getPaginated(0, PHP_INT_MAX);

        foreach($fixtures as $fixture) {
            $modes[$fixture->getId()] = $fmanager->getAllModes($fixture->getId());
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

        $manager = new SpectacleManager();
        $manager->postFixtureToSpectacle($idSpectacle, $idMode, $address);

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

        $manager = new SpectacleManager();
        $manager->deleteFixtureFromSpectacle($idFixture);

        $this->showFixtureSpectacle(['idSpectacle' => $idSpectacle]);
    }
}