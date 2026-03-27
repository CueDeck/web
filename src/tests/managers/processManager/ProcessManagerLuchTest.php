<?php

namespace managers;

use PHPUnit\Framework\TestCase;

// --- MOCKS DES FONCTIONS GLOBALES ---
if (!function_exists('managers\file_exists')) {
    function file_exists($path) {
        // On simule que le chemin PHP MAMP existe pour le test Windows
        if (strpos($path, 'MAMP') !== false) return true;
        return \file_exists($path);
    }
}

if (!function_exists('managers\is_executable')) {
    function is_executable($path) {
        return true; // On simule que le binaire PHP est toujours exécutable
    }
}

if (!function_exists('managers\realpath')) {
    function realpath($path) {
        // On simule que le chemin existe toujours en retournant le path tel quel
        return $path;
    }
}

class ProcessManagerLuchTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testLuchBuildsCorrectCommand()
    {
        // 1. On crée le Mock de ProcessManager
        // On précise qu'on veut mocker 'runInBackground'
        $pm = $this->getMockBuilder(ProcessManager::class)
                ->onlyMethods(['runInBackground'])
                ->getMock();

        // 2. On prépare une variable pour capturer la commande
        $capturedCommand = '';

        // 3. On configure le Mock pour intercepter l'argument
        $pm->expects($this->once())
        ->method('runInBackground')
        ->willReturnCallback(function($command) use (&$capturedCommand) {
            $capturedCommand = $command;
            return null;
        });

        // 4. Configuration de l'environnement de test
        $programme = "my_worker.php";
        $id = 42;
        $_SESSION['auth_token'] = "test_token_123";

        // 5. Exécution
        $pm->luch($programme, $id);

        // 6. LES VRAIES ASSERTIONS (Pour que PHPUnit soit content)
        $this->assertNotEmpty($capturedCommand, "La commande n'a pas été générée.");
        $this->assertStringContainsString($programme, $capturedCommand, "Le nom du programme est absent.");
        $this->assertStringContainsString((string)$id, $capturedCommand, "L'ID est absent.");
        $this->assertStringContainsString("test_token_123", $capturedCommand, "Le token est absent.");
        $this->assertStringContainsString("pdo_mysql", $capturedCommand, "L'extension pdo_mysql est absente.");
        $this->assertStringContainsString("2>&1", $capturedCommand, "La redirection d'erreur est absente.");
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testLuchWithEmptySession()
    {
        $pm = $this->getMockBuilder(ProcessManager::class)
                   ->onlyMethods(['runInBackground'])
                   ->getMock();

        unset($_SESSION['auth_token']); // Cas où la session est vide

        $pm->expects($this->once())
           ->method('runInBackground')
           ->with($this->callback(function($command) {
               // Le token doit être une chaîne vide à la fin de la commande
               // mais les arguments shellarg ajoutent des guillemets
               return strpos($command, "''") !== false || strpos($command, '""') !== false;
           }));

        $pm->luch("script.php", 1);
    }
}