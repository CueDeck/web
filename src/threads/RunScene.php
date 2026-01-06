<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\SceneManager;

file_put_contents(__DIR__ . '/thread.pid', getmypid());
$sceneManager = new SceneManager();
try {
    $sceneManager->runScene($argv[1]);
} finally {
    // Nettoyage
    if (file_exists(__DIR__ . '/thread.pid')) {
        unlink(__DIR__ . '/thread.pid');
    }
}