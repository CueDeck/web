<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;
use services\ServiceApi;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());

// Récupérer le token d'authentification
$authToken = $argv[2] ?? null;

// Reconstituer la session avec le token
if ($authToken) {
    session_start();
    $_SESSION['auth_token'] = $authToken;
}

$service = new ServiceApi();
$host = $service->getHost();
error_log("[RunSequence] Host from service: " . ($host ?: 'NO HOST'));

$manager = new ProcessManager();
$sequencesData = $service->getSequencesPaginated($argv[1], 0, 1000);
try {
    // Ouvrir une seule websocket pour tout le spectacle
    $manager->openWebsocketConnection($host);
    foreach ($sequencesData as $sequence) {
        $sceneData = $service->getScenesBySequence($sequence->getId());
        foreach ($sceneData as $scene) {
            if (!file_exists($threadPidFile)) { break 2; }
            $manager->runScene($scene->getId(), $host);
        }
    }
    $manager->closeWebsocketConnection();
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}
