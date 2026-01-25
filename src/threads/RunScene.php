<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;

$threadPidFile = __DIR__ . '/thread.pid';

error_log("[RunScene] Starting script");
error_log("[RunScene] Arguments: " . json_encode($argv));

file_put_contents($threadPidFile, getmypid());

// Récupérer le token d'authentification passé en paramètre
$authToken = $argv[2] ?? null;

error_log("[RunScene] Scene ID: " . ($argv[1] ?? 'NO ID'));
error_log("[RunScene] Token provided: " . ($authToken ? 'YES' : 'NO'));

// Reconstituer la session avec le token
if ($authToken) {
    session_start();
    $_SESSION['auth_token'] = $authToken;
    error_log("[RunScene] Token set in session");
}

$processManager = new ProcessManager();
try {
    $processManager->runScene($argv[1]);
} finally {
    // Nettoyage
    if (file_exists($threadPidFile)) {
        unlink($threadPidFile);
    }
}