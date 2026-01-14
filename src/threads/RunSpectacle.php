<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\SceneManager;
use managers\SequenceManager;
use managers\SpectacleManager;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());
$sceneManager = new SceneManager();
$sequencesManager = new SequenceManager();
$spectacleManager = new SpectacleManager();
$sequencesData = $sequencesManager->getPaginated($argv[1], 0, PHP_INT_MAX);
try {
    foreach ($sequencesData as $sequence) {
        
        $sceneData = $sequencesManager->getBySequenceId($sequence->getId());
        foreach ($sceneData as $scene) {
            // vérifier si on doit s'arrêter
            if (!file_exists($threadPidFile)) {break 2; }

            $sceneManager->runScene($scene->getId());
        }
    }
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}