<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;
use services\ServiceApi;

$threadPidFile = __DIR__ . '/thread.pid';

file_put_contents($threadPidFile, getmypid());

// R�cup�rer le token d'authentification et le host pass�s en param�tres
$authToken = $argv[2] ?? null;
$customHost = $argv[3] ?? null;

// Reconstituer la session avec le token
if ($authToken) {
    session_start();
    $_SESSION['auth_token'] = $authToken;
}

// Propager le host custom au thread et au ProcessManager
if ($customHost) {
    $GLOBALS['host'] = $customHost;
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['host'] = $customHost;
    }
}

$manager = new ProcessManager();
$service = new ServiceApi();
$sequencesData = $service->getSequencesPaginated($argv[1], 0, 1000);
try {
    foreach ($sequencesData as $sequence) {
        $sceneData = $service->getScenesBySequence($sequence->getId());
        foreach ($sceneData as $scene) {
            if (!file_exists($threadPidFile)) { break 2; }
            $manager->runScene($scene->getId());
        }
    }
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}
