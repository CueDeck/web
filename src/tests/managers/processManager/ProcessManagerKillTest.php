<?php

namespace managers;

// 1. DÉCLARATION IMMÉDIATE DU MOCK
if (!function_exists('managers\exec')) {
    function exec($command, &$output = null, &$result_code = null) {
        $GLOBALS['last_exec_command'] = $command;
        return 0;
    }
}

use PHPUnit\Framework\TestCase;



class ProcessManagerKillTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testKillWindows()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            $this->markTestSkipped('Test uniquement pour Windows.');
        }

        // On ré-instancie ICI pour être sûr qu'il utilise le exec() du dessus
        $pm = new ProcessManager();
        
        $pid = 12345;
        $pm->kill($pid);

        $this->assertEquals("taskkill /F /PID 12345", $GLOBALS['last_exec_command']);
    }
}