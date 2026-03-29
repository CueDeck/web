<?php

namespace managers;

/**
 * DÉCLARATION UNIQUE DES MOCKS
 * On vérifie si la fonction existe déjà pour éviter l'erreur "Cannot redeclare"
 */
if (!function_exists('managers\exec')) {
    function exec($command, &$output = null, &$result_code = null) {
        $GLOBALS['last_exec_command'] = $command;

        // Cas 1 : Simulation de isRunning (tasklist)
        if (strpos($command, 'tasklist') !== false) {
            // On extrait le PID de la commande "tasklist /FI \"PID eq 12345\""
            preg_match('/eq (\d+)/', $command, $matches);
            $pid = $matches[1] ?? '0';

            $output = [
                "Ligne 0: Nom de l'image",
                "Ligne 1: Le PID est ici : $pid", // <-- C'est l'index [1] que ta méthode vérifie !
                "Ligne 2: ======================"
            ];
            return 0;
        }
        
        // Cas 2 : Simulation de runInBackground (Unix)
        if (strpos($command, '& echo $!') !== false) {
            return "99999"; 
        }

        return 0;
    }

    function popen($command, $mode) {
        $GLOBALS['last_popen_command'] = $command;
        return "resource_fake";
    }

    function pclose($handle) {
        $GLOBALS['pclose_called'] = true;
        return 0;
    }
}

use PHPUnit\Framework\TestCase;

class ProcessManagerRunInBackgroundTest extends TestCase
{
    private $pm;

    protected function setUp(): void
    {
        $this->pm = new ProcessManager();
        // Reset des variables globales avant chaque test
        $GLOBALS['last_exec_command'] = null;
        $GLOBALS['last_popen_command'] = null;
        $GLOBALS['pclose_called'] = false;
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testIsRunning()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            $this->markTestSkipped('Test uniquement pour Windows.');
        }

        // On teste avec le PID 12345 (celui défini dans notre mock plus haut)
        $this->assertTrue($this->pm->isRunning(12345));
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testKill()
    {
        $pid = 555;
        $this->pm->kill($pid);

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $this->assertEquals("taskkill /F /PID $pid", $GLOBALS['last_exec_command']);
        } else {
            $this->assertEquals("kill -9 $pid", $GLOBALS['last_exec_command']);
        }
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRunInBackground()
    {
        $cmd = "php task.php";
        $result = $this->pm->runInBackground($cmd);

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $expected = 'start /B "" cmd /S /C "' . $cmd . '"';
            $this->assertEquals($expected, $GLOBALS['last_popen_command']);
            $this->assertTrue($GLOBALS['pclose_called']);
            $this->assertNull($result);
        } else {
            $this->assertEquals($cmd . " & echo $!", $GLOBALS['last_exec_command']);
            $this->assertEquals("99999", $result);
        }
    }
}