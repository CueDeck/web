<?php
namespace managers;

class ProcessManager {
    public function isRunning($pid) {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $out = [];
            exec("tasklist /FI \"PID eq $pid\"", $out);
            return count($out) > 1 && strpos($out[1], (string)$pid) !== false;
        } else {
            return posix_getpgid($pid) !== false;
        }
    }

    public function kill($pid) {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("taskkill /F /PID $pid");
        } else {
            exec("kill -9 $pid");
        }
    }

    public function runInBackground($command) {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Utilise 'pclose' et 'popen' pour détacher le processus sous Windows
            $finalCommand = 'start /B "" cmd /S /C "' . $command . '"';
            pclose(popen($finalCommand, "r"));
            return null; // Sous Windows, récupérer le PID exact via 'start' est complexe sans outils tiers
        } else {
            return exec($command . " > /dev/null 2>&1 & echo $!");
        }
    }
}