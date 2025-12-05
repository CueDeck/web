<?php
namespace controllers;

use config\Validation;
use managers\SceneManager;

class SceneController {
    
    public function showPaginatedScene(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $page = $params['page'] ?? 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide.']]);
            return;
        }

        $manager = new SceneManager();
        $scenes = $manager->getPaginated($idSpectacle, $offset, $limit);
        $totalScenes = $manager->getCount($idSpectacle);
        $totalPages = ceil($totalScenes / $limit);


        echo $twig->render('scene/SceneList.twig', [
            'scenes' => $scenes,
            'idSpectacle' => $idSpectacle,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);

    }

    public function addSceneForm(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide.']]);
            return;
        }

        echo $twig->render('scene/SceneAddForm.twig', ['idSpectacle' => $idSpectacle]);
    }

    public function addScene(array $params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $name = $_POST['name'] ?? null;
        $time = $_POST['time'] ?? null;
        $fadeIn = $_POST['fadeIn'] ?? null;
        $fadeOut = $_POST['fadeOut'] ?? null;
        $intensity = $_POST['intensity'] ?? null;
        $date = date('Y-m-d');

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de scène invalide.'; }
        if (!Validation::valType($time, 'string')) { $dVueError[] = 'Durée de scène invalide.'; }
        if (!Validation::valType($fadeIn, 'int')) { $dVueError[] = 'Fade In invalide.'; }
        if (!Validation::valType($fadeOut, 'int')) { $dVueError[] = 'Fade Out invalide.'; }
        if (!Validation::valType($intensity, 'int')) { $dVueError[] = 'Intensité invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneAddForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }

        $manager = new SceneManager();
        $manager->postScene($idSpectacle, $name, $time, $date);

        $this->showPaginatedScene(['idSpectacle' => $idSpectacle, 'page' => 1]);
    }
}