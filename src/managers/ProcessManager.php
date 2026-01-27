<?php
namespace managers;

use services\IService;
use services\ServiceApi;

class ProcessManager
{
    private IService $service;
    private string $host;
    private int $port = 80; // Tunnel TCP port (forwarded to local 10645)

    public function __construct() {
        $this->service = new ServiceApi();
        // $this->service = new ServiceSql();
        $this->host = $GLOBALS["host"] ?? "127.0.0.1";
    }

    public function isRunning($pid)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
        {
            $out = [];
            exec("tasklist /FI \"PID eq $pid\"", $out);
            return count($out) > 1 && strpos($out[1], (string)$pid) !== false;
        } else 
        {
            return posix_getpgid($pid) !== false;
        }
    }

    public function kill($pid)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
     {
            exec("taskkill /F /PID $pid");
        } else 
        {
            exec("kill -9 $pid");
        }
    }

    public function runInBackground($command)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
        {
            // Utilise 'pclose' et 'popen' pour détacher le processus sous Windows
            $finalCommand = 'start /B "" cmd /S /C "' . $command . '"';
            pclose(popen($finalCommand, "r"));
            return null; // Sous Windows, récupérer le PID exact via 'start' est complexe sans outils tiers
        } else 
        {
            return exec($command . " > /dev/null 2>&1 & echo $!");
        }
    }

    public function buildArtNetPacket(array $dmx_values): string
    {
        $data = "Art-Net\x00";
        $data .= chr(0x00) . chr(0x50); // Opcode ArtDMX
        $data .= chr(0x00) . chr(0x0e); // Protocol Version
        $data .= chr(0x00);             // Sequence
        $data .= chr(0x00);             // Physical
        $data .= chr(0x00) . chr(0x00); // Universe
        $data .= chr(count($dmx_values) >> 8) . chr(count($dmx_values) & 0xFF);

        foreach ($dmx_values as $value)
        {
            $data .= chr($value);
        }
        return $data;
    }

    public function luch($programme, $id): void
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
        {
            $phpPath = str_replace(['httpd.exe', 'php-cgi.exe'], 'php.exe', PHP_BINARY);
            if (!file_exists($phpPath))
            {
                //$phpExec = 'php'; 
                $phpDir = 'C:\MAMP\bin\php\php8.1.0'; 
                $phpExec = $phpDir . '\php.exe';
                $extDir = $phpDir . '\ext';
            } else
            {
                $phpExec = "\"$phpPath\"";
            }
        } else
        {
            $phpExec = PHP_BINARY;
        }
        $workerPath = realpath(__DIR__ . "/../threads/" . $programme);
        $logPath = dirname($workerPath) . DIRECTORY_SEPARATOR . "error.log";

        // Passer le token d'authentification et le host cible au thread
        $authToken = $_SESSION['auth_token'] ?? '';
        $host = $_SESSION['host'] ?? ($GLOBALS['host'] ?? '172.0.0.1');
        
        $command = $phpExec . " -d extension_dir=\"" . $extDir . "\"" 
         . " -d extension=pdo_mysql -d extension=openssl -d extension=curl "
         . escapeshellarg($workerPath) . " " . escapeshellarg($id) . " " . escapeshellarg($authToken) . " " . escapeshellarg($host) . " > " 
         . escapeshellarg($logPath) . " 2>&1";
        
        $this->runInBackground($command);
    }

        public function runScene(int $idScene): void
        {
            error_log("[ProcessManager] Starting runScene with ID: $idScene");
            
            $host = $this->host; // Doit être "127.0.0.1" pour le tunnel
            $port = $this->port; // Doit être 80 (ou votre REMOTE_PORT)
            
            // Création d'un socket TCP (SOCK_STREAM) au lieu de UDP
            $sock = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
            if ($sock === false) {
                error_log("[ProcessManager] Erreur socket_create: " . socket_strerror(socket_last_error()));
                return;
            }

            // Connexion au tunnel SSH
            if (!@socket_connect($sock, $host, $port)) {
                error_log("[ProcessManager] Connexion TCP au tunnel échouée sur $host:$port");
                socket_close($sock);
                return;
            }

            $numberOfStep = 50;
            $scene = $this->service->getSceneById($idScene);
            
            if ($scene === null) {
                socket_close($sock);
                throw new \Exception("Scene $idScene non trouvée");
            }
            
            $configs = $this->service->getValuesConfigScene($idScene);
            $dmx_base = array_fill(0, 512, [0, false]);
            foreach($configs as $config) {
                $dmx_base[$config['address'] + $config['numChannel']] = [(int)$config['value'], (bool)$config['isTechnical']];
            }

            // --- FADE IN ---
            $sleepTime = $scene->getFadeIn() > 0 ? (int)(($scene->getFadeIn() / $numberOfStep) * 1000000) : 0;
            for ($step = 1; $step <= $numberOfStep; $step++) {
                $frame = array_fill(0, 512, 0);
                $ratio = ($sleepTime == 0) ? 1 : ($step / $numberOfStep);

                for ($i = 0; $i < 512; $i++) {
                    $frame[$i] = $dmx_base[$i][1] ? $dmx_base[$i][0] : (int)($dmx_base[$i][0] * $ratio);
                }

                $data = $this->buildArtNetPacket($frame);
                socket_write($sock, $data, strlen($data)); // Envoi via TCP
                if ($sleepTime > 0) usleep($sleepTime / $numberOfStep);
                if ($sleepTime == 0) break; 
            }

            // --- MAINTIEN ---
            usleep($scene->getTime() * 1000000);

            // --- FADE OUT ---
            $sleepOut = $scene->getFadeOut() > 0 ? (int)(($scene->getFadeOut() / $numberOfStep) * 1000000) : 0;
            if ($sleepOut > 0) {
                for ($step = $numberOfStep; $step >= 0; $step--) {
                    $frame = array_fill(0, 512, 0);
                    $ratio = $step / $numberOfStep;

                    for ($i = 0; $i < 512; $i++) {
                        $frame[$i] = $dmx_base[$i][1] ? ($step == 0 ? 0 : $dmx_base[$i][0]) : (int)($dmx_base[$i][0] * $ratio);
                    }

                    $data = $this->buildArtNetPacket($frame);
                    socket_write($sock, $data, strlen($data));
                    usleep($sleepOut / $numberOfStep);
                }
            }

            socket_close($sock);
        }


    public function runFixture(int $idFixture): void 
    {
        $port = $this->port;
        $sock = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($sock === false) {
            error_log("[ProcessManager] Création socket TCP échouée");
            return;
        }

        socket_set_option($sock, SOL_SOCKET, SO_SNDTIMEO, ['sec' => 3, 'usec' => 0]);

        if (!@socket_connect($sock, $this->host, $port)) {
            error_log("[ProcessManager] Connexion au tunnel échouée");
            socket_close($sock);
            return;
        }

        $dmx_value = array_fill(0, 512, 0);
        $configs = $this->service->getValuesConfigSpectacleFixture($idFixture);
        foreach($configs as $config)
        {
            $dmx_value[$config['address'] + $config['numChannel']] = (int)$config['value'];
        }
        $data = $this->buildArtNetPacket($dmx_value);
        socket_write($sock, $data, strlen($data));
        socket_close($sock);
    }

}