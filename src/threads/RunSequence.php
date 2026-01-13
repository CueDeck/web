<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\SceneManager;
use managers\SequenceManager;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());
$sceneManager = new SceneManager();
$sequencesManager = new SequenceManager();
$scenesData = $sequencesManager->getBySequenceId($argv[1]);
try {
    foreach ($scenesData as $scene) {
        // vérifier si on doit s'arrêter
        if (!file_exists($threadPidFile)) { break; }

        $sceneManager->runScene($scene->getId());
    }
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}