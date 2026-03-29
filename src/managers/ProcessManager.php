<?php
namespace managers;

use services\IService;
use services\ServiceApi;

class ProcessManager
{
    private IService $service;
    private int $port = 443;
    /** @var resource|null */
    private $wsSocket = null;

    private function logDebug(string $message): void
    {
        // When launched from the CLI worker, echo so it lands in the thread log; otherwise fall back to the PHP log.
        if (php_sapi_name() === 'cli') {
            echo '[' . date('H:i:s') . "] " . $message . PHP_EOL;
        } else {
            error_log($message);
        }
    }

    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function isRunning($pid)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // @codeCoverageIgnoreStart
            $out = [];
            exec("tasklist /FI \"PID eq $pid\"", $out);
            return count($out) > 1 && strpos($out[1], (string)$pid) !== false;
            // @codeCoverageIgnoreEnd
        }
        else {
            return posix_getpgid($pid) !== false;
        }
    }

    public function kill($pid)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // @codeCoverageIgnoreStart
            exec("taskkill /F /PID $pid");
            // @codeCoverageIgnoreEnd
        }
        else {
            exec("kill -9 $pid");
        }
    }

    public function runInBackground($command)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // @codeCoverageIgnoreStart
            // Utilise 'pclose' et 'popen' pour détacher le processus sous Windows
            $finalCommand = 'start /B "" cmd /S /C "' . $command . '"';
            pclose(popen($finalCommand, "r"));
            return null;
            // @codeCoverageIgnoreEnd
        }
        else {
            return exec($command . " & echo $!");
        }
    }

    public function luch($programme, $id): void
    {
        $extDir = '';

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // @codeCoverageIgnoreStart
            $phpPath = str_replace(['httpd.exe', 'php-cgi.exe'], 'php.exe', PHP_BINARY);
            if (!file_exists($phpPath)) {
                $phpDir = 'C:\MAMP\bin\php\php8.1.0';
                $phpExec = $phpDir . '\php.exe';
                $extDir = $phpDir . '\ext';
            } else
            {
                $phpExec = "\"$phpPath\"";
            }
            // @codeCoverageIgnoreEnd
        }
        else {
            $phpExec = PHP_BINARY ?: 'php';
            if (!@is_executable($phpExec)) {
                $phpExec = 'php';
            }
        }
        $workerPath = realpath(__DIR__ . "/../threads/" . $programme);
        $logPath = dirname($workerPath) . DIRECTORY_SEPARATOR . "error.log";

        // Passer le token d'authentification et le host cible au thread
        $authToken = $_SESSION['auth_token'] ?? '';

        $command = $phpExec . " -d extension_dir=\"" . $extDir . "\""
         . " -d extension=pdo_mysql -d extension=openssl -d extension=curl "
         . escapeshellarg($workerPath) . " " . escapeshellarg($id) . " "
         . escapeshellarg($authToken) . " > "
         . escapeshellarg($logPath) . " 2>&1";

        $this->runInBackground($command);
    }


    /**
     * Encode les données pour le protocole WebSocket (Binary frame)
     */
    private function encodeWebSocketFrame($payload): string
    {
        $length = strlen($payload);
        if ($length <= 125) {
        $header = pack('CC', 0x82, 0x80 | $length);
        } elseif ($length <= 65535) {
            $header = pack('CCn', 0x82, 0x80 | 126, $length);
        } else {
            $header = pack('CCJ', 0x82, 0x80 | 127, $length);
        }

        $mask = random_bytes(4);
        $maskedPayload = '';
        for ($i = 0; $i < $length; $i++) {
            $maskedPayload .= $payload[$i] ^ $mask[$i % 4];
        }
        return $header . $mask . $maskedPayload;
    }

    /**
     * Construit un paquet Art-Net standard
     */
    private function buildArtNetPacket(array $dmxData): string
    {
        $packet = "Art-Net\0" . pack("v", 0x5000) . pack("n", 14) . pack("C", 0)
        . pack("C", 0) . pack("v", 0) . pack("n", 512);
        for ($i = 0; $i < 512; $i++) {
            $packet .= pack("C", $dmxData[$i] ?? 0);
        }
        return $packet;
    }

    /**
     * Gère la connexion SSL et le Handshake pour chaque envoi
     */
    public function openWebsocketConnection(string $host): bool
    {
        $remote = "ssl://" . $host . ":" . $this->port;
        $this->logDebug("[DMX] Connecting to {$remote}");

        $context = stream_context_create([
            "ssl" => [
                "verify_peer" => false, "verify_peer_name" => false, ], ]);

        $sp = @stream_socket_client($remote, $errno, $errstr, 2, STREAM_CLIENT_CONNECT, $context);
        if (!$sp) {
            $this->logDebug("[DMX] Connection failed: {$errstr} ({$errno})");
            return false;
        }

        $this->logDebug("[DMX] TCP connection established, sending websocket handshake");

        // --- HANDSHAKE WEBSOCKET ---
        $key = base64_encode(random_bytes(16));
        $header = "GET / HTTP/1.1\r\n";
        $header .= "Host: " . $host . "\r\n";
        $header .= "Upgrade: websocket\r\n";
        $header .= "Connection: Upgrade\r\n";
        $header .= "Sec-WebSocket-Key: " . $key . "\r\n";
        $header .= "Sec-WebSocket-Version: 13\r\n";
        $header .= "\r\n"; // Fin des headers obligatoire

        $this->logDebug("[DMX] Sending handshake:\n" . $header);

        fwrite($sp, $header);

        $response = "";
        $timeout = time() + 2;
        while (!feof($sp) && time() < $timeout) {
            $line = fgets($sp, 1024);
            $response .= $line;
            if ($line === "\r\n") {
                break;
            }
        }

        if (strpos($response, '101') !== false) {
            stream_set_blocking($sp, true);
            $this->wsSocket = $sp;
            $this->logDebug("[DMX] Websocket handshake OK, connection open");
            return true;
        }
        $respSnippet = substr($response, 0, 4000);
        fclose($sp);
        $this->logDebug('[DMX] Websocket handshake failed, response was: ' . $respSnippet);
        return false;
    }

    public function closeWebsocketConnection(): void
    {
        if ($this->wsSocket && is_resource($this->wsSocket)) {
            fclose($this->wsSocket);
        }
        $this->wsSocket = null;
    }

    /**
     * Envoie un paquet Art-Net encapsulé dans une trame WebSocket.
     * Réutilise la connexion si elle est déjà ouverte, sinon tente d'ouvrir une connexion.
     */
    private function sendWebsocketArtNet($dmxData, $host): void
    {
        $this->logDebug("[DMX] Preparing frame for host {$host}:{$this->port}");

        // Ensure socket is open (or reopen if needed)
        if (!$this->wsSocket || !is_resource($this->wsSocket) || feof($this->wsSocket)) {
            $this->logDebug("[DMX] No active websocket, attempting to open");
            if (!$this->openWebsocketConnection($host)) {
                $this->logDebug('[DMX] Unable to open websocket connection');
                return;
            }
        }

        $artNetPacket = $this->buildArtNetPacket($dmxData);
        $wsFrame = $this->encodeWebSocketFrame($artNetPacket);
        $written = @fwrite($this->wsSocket, $wsFrame);
        if ($written === false) {
            $this->logDebug('[DMX] Failed to write frame, closing socket');
            $this->closeWebsocketConnection();
            return;
        }
        $this->logDebug("[DMX] Frame sent successfully");
        usleep(5000);
    }

    public function runScene(int $idScene, string $host): void
    {
        $scene = $this->service->getSceneById($idScene);
        if ($scene === null) {
            return;
        }

        $fadeInMs = $scene->getFadeIn();
        $fadeOutMs = $scene->getFadeOut();
        $intensityFactor = max(0, min(255, $scene->getIntensity())) / 255;
        $this->logDebug(
            "[Scene {$idScene}] Starting scene. fadeIn={$fadeInMs}ms, " .
            "time={$scene->getTime()}s, fadeOut={$fadeOutMs}ms, intensityFactor=" .
            number_format($intensityFactor, 2)
        );

        $configs = $this->service->getValuesConfigScene($idScene);
        $dmx_base = array_fill(0, 512, [0, false]);
        foreach($configs as $config) {
            $isTechnical = (bool)$config['isTechnical'];
            $baseValue = (int)$config['value'];
            $adjusted = $isTechnical ? $baseValue : (int)min(255, round($baseValue * $intensityFactor));
            $dmx_base[$config['address'] + $config['numChannel']] = [$adjusted, $isTechnical];
        }

        $numberOfStep = 20; // Réduit pour éviter de saturer le tunnel SSL

        // Si aucune connexion websocket n'est déjà ouverte, gérer l'ouverture/fermeture
        $manageSocket = false;
        if (!$this->wsSocket || !is_resource($this->wsSocket) || feof($this->wsSocket)) {
            $manageSocket = true;
            if (!$this->openWebsocketConnection($host)) {
                $this->logDebug("[Scene {$idScene}] Cannot open websocket, aborting scene");
                return;
            }
        }

        try {
            $this->fadeIn($idScene, $dmx_base, $fadeInMs, $numberOfStep, $host);

            $this->logDebug("[Scene {$idScene}] Holding scene for {$scene->getTime()}s");
            usleep($scene->getTime() * 1000000);

            $this->fadeOut($idScene, $dmx_base, $fadeOutMs, $numberOfStep, $host);
            $this->logDebug("[Scene {$idScene}] Scene finished");
        } finally {
            if ($manageSocket) {
                $this->closeWebsocketConnection();
            }
        }
    }

    private function fadeIn(int $idScene, array $dmx_base, int $fadeInMs, int $numberOfStep, string $host): void{
        $sleepTime = $fadeInMs > 0 ? (int)(($fadeInMs * 1000) / $numberOfStep) : 0; // fadeIn is in ms; sleep is µs
        for ($step = 1; $step <= $numberOfStep; $step++) {
            $current_dmx = array_fill(0, 512, 0);
            $ratio = ($sleepTime == 0) ? 1 : ($step / $numberOfStep);

            $this->logDebug("[Scene {$idScene}] Fade in step {$step}/{$numberOfStep}
                ratio=" . number_format($ratio, 2));

            for ($i = 0; $i < 512; $i++) {
                $current_dmx[$i] = $dmx_base[$i][1] ? $dmx_base[$i][0] : (int)($dmx_base[$i][0] * $ratio);
            }

            $this->sendWebsocketArtNet($current_dmx, $host);
            if ($sleepTime > 0) {
                usleep($sleepTime);
            }
        }
    }

    private function fadeOut(int $idScene, array $dmx_base, int $fadeOutMs, int $numberOfStep, string $host): void{
        $sleepTime = $fadeOutMs > 0 ? (int)(($fadeOutMs * 1000) / $numberOfStep) : 0; // fadeOut is in ms; sleep is µs
        for ($step = $numberOfStep; $step >= 0; $step--) {
            $current_dmx = array_fill(0, 512, 0);
            $ratio = ($sleepTime == 0) ? 1 : ($step / $numberOfStep);

            $this->logDebug("[Scene {$idScene}] Fade out step {$step}/{$numberOfStep}
                ratio=" . number_format($ratio, 2));

            for ($i = 0; $i < 512; $i++) {
                $current_dmx[$i] = $dmx_base[$i][1] ? ($step == 0 ? 0 : $dmx_base[$i][0])
                    : (int)($dmx_base[$i][0] * $ratio);
            }

            $this->sendWebsocketArtNet($current_dmx, $host);
            if ($sleepTime > 0) {
                usleep($sleepTime);
            }
        }
    }
    

    public function runFixture(int $idFixture, string $host): void
    {
        $dmx_value = array_fill(0, 512, 0);
        $configs = $this->service->getValuesConfigSpectacleFixture($idFixture);
        foreach($configs as $config) {
            $dmx_value[$config['address'] + $config['numChannel']] = (int)$config['value'];
        }
        $this->sendWebsocketArtNet($dmx_value, $host);
    }

}
