<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;
use managers\SceneManager;
use managers\SequenceManager;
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

$service = new ServiceApi();
$manager = new ProcessManager();
$scenesData = $service->getScenesBySequence($argv[1]);
try {
    foreach ($scenesData as $scene) {
        if (!file_exists($threadPidFile)) { break; }
        $manager->runScene($scene->getId());
    }
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}
