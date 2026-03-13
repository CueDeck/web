<?php
namespace services;

use entities\Channel;
use entities\ChannelType;
use factories\SpectacleFactory;
use factories\FixtureFactory;
use factories\ModeFactory;
use factories\SceneFactory;
use factories\SequenceFactory;
use factories\ChannelFactory;

class ServiceApi extends AbsServiceApi implements IService
{
    use SpectacleServiceApiTrait, SceneServiceApiTrait, SequenceServiceApiTrait, AuthServiceApiTrait, FixtureServiceApiTrait;

    protected function request(
        string $method,
        string $url,
        ?array $data = null,
        bool $retry = false,
        ?string $token = null
    )
    {
        $jsonPayload = $data ? json_encode($data) : null;

        $headers = [
            "Accept: application/json", "Content-Type: application/json", ];

        // LOG: Afficher la requête
        error_log("[API] $method " . $url);

        if ($jsonPayload) {
            $headers[] = "Content-Length: " . strlen($jsonPayload);
        }

        $activeToken = $token ?? ($_SESSION['auth_token'] ?? null);

        if ($activeToken) {
            $headers[] = "Authorization: Bearer " . trim($activeToken);
        }

        // Utiliser cURL pour une meilleure gestion HTTPS
        if (extension_loaded('curl')) {
            error_log("[API] Using cURL");
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            if ($jsonPayload) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }

            $response = curl_exec($ch);
            $this->lastHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $curlError = curl_error($ch);

            error_log("[API] Response Code: " . $this->lastHttpCode);
            if ($curlError) {
                error_log("[API] cURL Error: " . $curlError);
            }

            // Séparer les headers de la réponse
            return substr($response, $header_size);
        }

        // Fallback sur file_get_contents
        error_log("[API] Using file_get_contents (fallback)");
        $options = [
            "http" => [
                "method" => $method,
                "header" => implode("\r\n", $headers),
                "content" => $jsonPayload,
                "ignore_errors" => true,
            ]
        ];

        $context = stream_context_create($options);
        error_log("[API] Attempting request to: " . $url);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            error_log("[API] file_get_contents returned FALSE");
            $error = error_get_last();
            if ($error) {
                error_log("[API] Last error: " . $error['message']);
            }
        } else {
            error_log("[API] file_get_contents returned data: " . strlen($response) . " bytes");
        }

        if (isset($http_response_header)) {
            error_log("[API] HTTP Headers received");
            preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0], $matches);
            $this->lastHttpCode = (int)($matches[1] ?? 0);
            error_log("[API] Response Code: " . $this->lastHttpCode);
        } else {
            error_log("[API] No HTTP headers available");
            $this->lastHttpCode = null;
        }

        if ($this->lastHttpCode === 401 && !$retry && isset($_SESSION['refresh_token'])) {
            if ($this->refresh()) {
                return $this->request($method, $url, $data, true);
            }
        }

        return $response;
    }

    protected function getUrl(string $url)
    {
        return $this->request("GET", $url);
    }

    protected function postUrl(string $url, array $data)
    {
        return $this->request("POST", $url, $data);
    }

    protected function putUrl(string $url, array $data)
    {
        return $this->request("PUT", $url, $data);
    }

    protected function deleteUrl(string $url)
    {
        return $this->request("DELETE", $url);
    }


}

