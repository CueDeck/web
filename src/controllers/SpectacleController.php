<?php
namespace controllers;

use config\Validation;
use managers\SpectacleManager;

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
}