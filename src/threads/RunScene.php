<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\SceneManager;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());
$sceneManager = new SceneManager();
try {
    $sceneManager->runScene($argv[1]);
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}