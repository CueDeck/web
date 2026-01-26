<?php
namespace managers;

use services\IService;
use services\ServiceApi;

class ProcessManager
{
    private IService $service;
    private string $host = "192.168.1.88";

    public function __construct() {
        $this->service = new ServiceApi();
        // $this->service = new ServiceSql();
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

        // Passer le token d'authentification en variable d'environnement
        $authToken = $_SESSION['auth_token'] ?? '';
        
        $command = $phpExec . " -d extension_dir=\"" . $extDir . "\"" 
         . " -d extension=pdo_mysql -d extension=openssl -d extension=curl "
         . escapeshellarg($workerPath) . " " . escapeshellarg($id) . " " . escapeshellarg($authToken) . " > " 
         . escapeshellarg($logPath) . " 2>&1";
        
        $this->runInBackground($command);
    }

    public function runScene(int $idScene): void
    {
        error_log("[ProcessManager] Starting runScene with ID: $idScene");
        
        $host = $this->host;
        $port = 6454;
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        $numberOfStep = 50;

        $dmx_value = array_fill(0, 512, [0, false]);
        $scene = $this->service->getSceneById($idScene);
        
        if ($scene === null) {
            error_log("[ProcessManager] ERROR: Scene with ID $idScene not found or API is unreachable");
            throw new \Exception("Scene with ID $idScene not found or API is unreachable");
        }
        
        $configs = $this->service->getValuesConfigScene($idScene);
        foreach($configs as $config)
        {
            $dmx_value[$config['address'] + $config['numChannel']] = 
                [(int)$config['value'], (bool)$config['isTechnical']];
        }

        $sleepTime = $scene->getFadeIn() > 0 ? (int)(($scene->getFadeIn() / $numberOfStep) * 1000) : 0;
        if ($sleepTime == 0)
        {
            for ($i = 0; $i < 512; $i++)
            {
                $dmx_value[$i] = $dmx_value[$i][0];
            }
            $data = $this->buildArtNetPacket($dmx_value);
            socket_sendto($sock, $data, strlen($data), 0, $host, $port);
        } else 
        {
            for ($step = 1; $step <= $numberOfStep; $step+=1)
            {
                $frame_data = array_fill(0, 512, [0, false]);
                $ratio = $step /$numberOfStep;

                for ($i = 0; $i < 512; $i++)
                {
                    if ($dmx_value[$i][1])
                    {
                        $frame_data[$i] = $dmx_value[$i][0];
                    } else
                    {
                        $frame_data[$i] = $dmx_value[$i][0]  * $ratio;
                    }
                    
                }

                $data = $this->buildArtNetPacket($frame_data);

                socket_sendto($sock, $data, strlen($data), 0, $host, $port);
                usleep($sleepTime);
            }
        }
        usleep($scene->getTime() * 1000000);


        $sleepTime = $scene->getFadeOut() > 0 ? (int)(($scene->getFadeOut() / $numberOfStep) * 1000) : 0;
        if ($sleepTime != 0)
        {
            for ($step = $numberOfStep; $step >= 0; $step-=1)
            {
                $frame_data = array_fill(0, 512, 0);
                $ratio = $step / $numberOfStep;

                for ($i = 0; $i < 512; $i++)
                {
                    if ($dmx_value[$i][1])
                    {
                        $frame_data[$i] = ($step == 0) ? 0 : $dmx_value[$i][0];
                    } else
                    {
                        $frame_data[$i] = $dmx_value[$i][0]  * $ratio;
                    }
                }

                $data = $this->buildArtNetPacket($frame_data);
                socket_sendto($sock, $data, strlen($data), 0, $host, $port);
                usleep($sleepTime);
            }
        }
        socket_close($sock);
    }

    public function runFixture(int $idFixture): void 
    {
        $host = $this->host;
        $port = 6454;
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        $dmx_value = array_fill(0, 512, 0);
        $configs = $this->service->getValuesConfigSpectacleFixture($idFixture);
        foreach($configs as $config)
        {
            $dmx_value[$config['address'] + $config['numChannel']] = (int)$config['value'];
        }
        $data = $this->buildArtNetPacket($dmx_value);
        socket_sendto($sock, $data, strlen($data), 0, $host, $port);
        socket_close($sock);
    }

}