<?php

namespace managers;





// 1. DÉCLARATION DU MOCK (Avant tout chargement de classe)
if (!function_exists('managers\exec')) {
    function exec($command, &$output = [], &$result_code = null) {
    if (strpos($command, 'tasklist') !== false) {
        $pid = explode('eq ', $command)[1];
        $pid = rtrim($pid, '"');
        $output = [
            "En-tête inutile",
            "MonProcessus.exe           $pid Console" // On place le PID en index 1
        ];
        return;
    }
    \exec($command, $output, $result_code);
}
}

use managers\ProcessManager;
use PHPUnit\Framework\TestCase;

class ProcessManagerIsRunningTest extends TestCase
{
    private $processManager;

    protected function setUp(): void
    {
        $this->processManager = new ProcessManager();
        $GLOBALS['last_exec_command'] = null;
    }

    /**
     * Test pour les systèmes basés sur Unix (Linux, macOS)
     */
    public function testIsRunningUnix()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $this->markTestSkipped('Test uniquement pour les systèmes Unix.');
        }

        // On teste avec le PID du processus actuel qui est forcément en cours d'exécution
        $currentPid = getmypid();
        $this->assertTrue($this->processManager->isRunning($currentPid));

        // On teste avec un PID normalement inexistant (très élevé)
        $this->assertFalse($this->processManager->isRunning(9999999));
    }

    /**
     * Test pour Windows
     */
    public function testIsRunningWindowsMocked()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            $this->markTestSkipped('Test uniquement pour Windows.');
        }
        $pm = new ProcessManager();
        
        // Ce test passera car notre "faux" exec met le PID à l'index 1
        $this->assertTrue($pm->isRunning(1234));
    }
}