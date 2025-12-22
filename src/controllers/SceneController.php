<?php
namespace controllers;

use config\Validation;
use managers\SceneManager;
use managers\FixtureManager;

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
        $manager->postScene($idSpectacle, [
            'name' => $name,
            'time' => $time,
            'fadeIn' => $fadeIn,
            'fadeOut' => $fadeOut,
            'intensity' => $intensity,
            'date' => $date
        ]);

        $this->showPaginatedScene(['idSpectacle' => $idSpectacle, 'page' => 1]);
    }

    public function deleteScene(array $params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scène invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneList.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }
        $manager = new SceneManager();
        $manager->deleteScene($idScene);

        $this->showPaginatedScene(['idSpectacle' => $idSpectacle, 'page' => 1]);
    }

    public function showDetailScene(array $params) {
        global $twig;
        
        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        if (!Validation::valType($idSpectacle, 'int') || !Validation::valType($idScene, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide ou identifiant de scène invalide.']]);
            return;
        }

        $manager = new SceneManager();
        $detailScene = $manager->getDetailScene($idScene);
        echo $twig->render('scene/SceneDetail.twig', ['detailScene' => $detailScene, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function addFixtureForm(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        if (!Validation::valType($idSpectacle, 'int') || !Validation::valType($idScene, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide ou identifiant de scène invalide.']]);
            return;
        }

        $manager = new FixtureManager();
        $fixture = $manager->getFixtureNotInScene($idScene, $idSpectacle);

        echo $twig->render('scene/SceneAddFixtureForm.twig', ['fixtures' => $fixture, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function addFixture(array $params) {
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

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scène invalide.'; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de projecteur invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneAddFixtureForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
            return;
        }
        $manager = new SceneManager();
        $manager->postFixtureToScene($idScene, $idFixture, $idMode);


        $this->showDetailScene(['idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function saveConfig(array $params) {
        global $twig;
        $dVueError = [];

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $configs = $_POST['config'] ?? [];

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scène invalide.'; }
        if (empty($configs) || !is_array($configs)) {
            $dVueError[] ='Aucune donnée valide reçue.';
        }


        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneDetail.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
            return;
        }
        $manager = new SceneManager();
        $manager->updateConfig($idScene, $configs);
        
        
        $this->showDetailScene(['idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function updateSceneForm(array $params){
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        $manager = new SceneManager();
        $oldScene = $manager->getSceneById($idScene);

        echo $twig->render('scene/SceneUpdateForm.twig', ['idScene' => $idScene, 'idSpectacle' => $idSpectacle ,'oldScene' => $oldScene]);
    }

    public function updateScene(array $params){
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        $name = $_POST['name'] ?? null;
        $time = $_POST['time'] ?? null;
        $fadeIn = $_POST['fadeIn'] ?? null;
        $fadeOut = $_POST['fadeOut'] ?? null;
        $intensity = $_POST['intensity'] ?? null;
        $date = date('Y-m-d');

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scene invalide'; }
        if (!Validation::valType($name, 'string')) { $dVueError[] = 'Nom de scène invalide.'; }
        if (!Validation::valType($time, 'string')) { $dVueError[] = 'Durée de scène invalide.'; }
        if (!Validation::valType($fadeIn, 'int')) { $dVueError[] = 'Fade In invalide.'; }
        if (!Validation::valType($fadeOut, 'int')) { $dVueError[] = 'Fade Out invalide.'; }
        if (!Validation::valType($intensity, 'int')) { $dVueError[] = 'Intensité invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneUpdateForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle]);
            return;
        }

        $manager = new SceneManager();
        $manager->updateScene($idScene, ['name' => $name, 'time' => $time, 'fadeIn' => $fadeIn, 'fadeOut' => $fadeOut, 'intensity' => $intensity, 'date' => $date]);
        
        $this->showPaginatedScene(['idSpectacle' => $idSpectacle]);

    }

    public function runScene(array $params){
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;

        if (!Validation::valType($idSpectacle, 'int') || !Validation::valType($idScene, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide ou identifiant de scène invalide.']]);
            return;
        }

        $manager = new SceneManager();
        $manager->runScene($idScene);

        $this->showDetailScene(['idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function removeFixtureForm(array $params) {
        global $twig;

        $idSpectacle = $params['idSpectacle'] ?? null;
        $idScene = $params['idScene'] ?? null;
        if (!Validation::valType($idSpectacle, 'int') || !Validation::valType($idScene, 'int')) {
            echo $twig->render('spectacle/SpectaclesList.twig', ['dVueError' => ['Identifiant de spectacle invalide ou identifiant de scène invalide.']]);
            return;
        }

        $manager = new FixtureManager();
        $fixture = $manager->getFixtureInScene($idScene, $idSpectacle);

        echo $twig->render('scene/SceneAddFixtureForm.twig', ['fixtures' => $fixture, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
    }

    public function removeFixture(array $params) {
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

        if (!Validation::valType($idSpectacle, 'int')) { $dVueError[] = 'Identifiant de spectacle invalide.'; }
        if (!Validation::valType($idScene, 'int')) { $dVueError[] = 'Identifiant de scène invalide.'; }
        if (!Validation::valType($idFixture, 'int')) { $dVueError[] = 'Identifiant de projecteur invalide.'; }

        if (!empty($dVueError)) {
            echo $twig->render('scene/SceneRemoveFixtureForm.twig', ['dVueError' => $dVueError, 'idSpectacle' => $idSpectacle, 'idScene' => $idScene]);
            return;
        }
        $manager = new SceneManager();
        $manager->removeFixtureFromScene($idScene, $idFixture, $idMode);
    }

}