<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;
use managers\SceneManager;
use managers\SequenceManager;
use services\ServiceApi;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());

// Récupérer le token d'authentification passé en paramètre
$authToken = $argv[2] ?? null;

// Reconstituer la session avec le token
if ($authToken) {
    session_start();
    $_SESSION['auth_token'] = $authToken;
}

$service = new ServiceApi();
$manager = new ProcessManager();
$scenesData = $service->getScenesBySequence($argv[1]);
try {
    foreach ($scenesData as $scene) {
        // vérifier si on doit s'arrêter
        if (!file_exists($threadPidFile)) { break; }

        $manager->runScene($scene->getId());
    }
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}