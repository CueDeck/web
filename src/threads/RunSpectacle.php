<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\SceneManager;
use managers\SequenceManager;
use managers\SpectacleManager;

file_put_contents(__DIR__ . '/sequence.pid', getmypid());
$sceneManager = new SceneManager();
$sequencesManager = new SequenceManager();
$spectacleManager = new SpectacleManager();
$scenesData = $sequencesManager->getBySequenceId($argv[1]);
try {
    foreach ($scenesData as $scene) {
        // vérifier si on doit s'arrêter
        if (!file_exists(__DIR__ . '/sequence.pid')) break;

        $sceneManager->runScene($scene->getId());
    }
} finally {
    // Nettoyage
    if (file_exists(__DIR__ . '/sequence.pid')) {
        unlink(__DIR__ . '/sequence.pid');
    }
}