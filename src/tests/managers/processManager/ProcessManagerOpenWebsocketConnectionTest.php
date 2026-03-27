<?php

namespace managers;

use PHPUnit\Framework\TestCase;

// --- MOCKS DES STREAMS ---
if (!function_exists('managers\stream_socket_client')) {
    function stream_socket_client($remote, &$errno, &$errstr, $timeout, $flags, $context) {
        // On simule une connexion réussie en ouvrant un flux temporaire
        return fopen('php://temp', 'r+');
    }
    
    function stream_set_blocking($res, $bool) { return true; }
}

if (!function_exists('managers\fgets')) {
    function fgets($handle, $length = null) {
        // On récupère les lignes stockées dans la globale
        if (!isset($GLOBALS['lines_to_read']) || empty($GLOBALS['lines_to_read'])) {
            return false;
        }
        // On distribue la ligne suivante
        return array_shift($GLOBALS['lines_to_read']);
    }
}

class ProcessManagerOpenWebsocketConnectionTest extends TestCase
{
    private $pm;

    protected function setUp(): void
    {
        // On utilise un Mock partiel pour ignorer logDebug qui n'est pas définie ici
        $this->pm = $this->getMockBuilder(ProcessManager::class)
                         ->onlyMethods(['logDebug'])
                         ->getMock();
        
        $GLOBALS['mock_http_response'] = "";
    }

    
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testOpenWebsocketConnectionSuccess()
    {
        $pm = $this->getMockBuilder(ProcessManager::class)
                   ->onlyMethods(['logDebug'])
                   ->getMock();

        // On prépare EXACTEMENT ce que le serveur répondrait ligne par ligne
        // Ta méthode s'arrête quand elle voit "\r\n" seul.
        $GLOBALS['lines_to_read'] = [
            "HTTP/1.1 101 Switching Protocols\r\n",
            "Upgrade: websocket\r\n",
            "Connection: Upgrade\r\n",
            "\r\n" // La ligne vide qui arrête la boucle while dans ton code
        ];

        $result = $pm->openWebsocketConnection("localhost");

        $this->assertTrue($result, "Le handshake devrait réussir car le code 101 est présent dans la réponse.");
    }

    public function testOpenWebsocketConnectionFailure()
    {
        // FAIS LA MÊME CHOSE ICI :
        $pm = $this->getMockBuilder(ProcessManager::class)
                   ->onlyMethods(['logDebug'])
                   ->getMock();

        $GLOBALS['mock_ws_response'] = "HTTP/1.1 404 Not Found\r\n\r\n";

        $result = $pm->openWebsocketConnection("localhost");

        $this->assertFalse($result);
    }
}