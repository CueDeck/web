<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use managers\ProcessManager;

$threadPidFile = __DIR__ . '/thread.pid';

error_log("[RunScene] Starting script");
error_log("[RunScene] Arguments: " . json_encode($argv));

file_put_contents($threadPidFile, getmypid());

// R�cup�rer le token d'authentification et le host pass�s en param�tres
$authToken = $argv[2] ?? null;
$customHost = $argv[3] ?? null;

error_log("[RunScene] Scene ID: " . ($argv[1] ?? 'NO ID'));
error_log("[RunScene] Token provided: " . ($authToken ? 'YES' : 'NO'));
error_log("[RunScene] Host provided: " . ($customHost ?: 'NO HOST'));

// Reconstituer la session avec le token
if ($authToken) {
    session_start();
    $_SESSION['auth_token'] = $authToken;
    error_log("[RunScene] Token set in session");
}

// Propager le host custom au thread
if ($customHost) {
    $GLOBALS['host'] = $customHost;
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['host'] = $customHost;
    }
    error_log("[RunScene] Host set to $customHost");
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
