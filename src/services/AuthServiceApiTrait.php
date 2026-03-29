<?php
namespace services;

trait AuthServiceApiTrait
{
    public function logInByEmail(string $email, string $password): bool
    {
        $response = $this->postUrl($this->apiUrl . "auth/login", [
            "email" => $email, "password" => $password
            ]);
        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['accessToken'])) {
                $token = $data['accessToken'];
                $_SESSION['auth_token'] = $token;
                $_SESSION['refresh_token'] = $data['refreshToken'];

                $urlMe = $this->apiUrl . "auth/me/";

                $opts = [
                    "http" => [
                        "method" => "GET",
                        "header" => "Authorization: Bearer " . trim($token) . "\r\n"
                            . "Accept: application/json\r\n",
                        "ignore_errors" => true,
                        "follow_location" => false
                    ]
                ];
                $context = stream_context_create($opts);
                $meResponse = file_get_contents($urlMe, false, $context);

                $_SESSION['id'] = "pas auth me";
                $_SESSION['debug'] = $http_response_header;

                if ($meResponse !== false && $this->lastHttpCode === 200) {
                    $meData = json_decode($meResponse, true);
                    $_SESSION['id'] = $meData['id'];
                    return true;
                }
            }
        }
        return false;
    }

    public function logInByUsername(string $username, string $password): bool
    {
        throw new \Exception("Not implemented yet");
    }

    private function refresh(): bool
    {
        if (!isset($_SESSION['refresh_token'])) {
            return false;
        }

        $response = $this->request(
            "POST", $this->apiUrl . "auth/refresh", [
            "refreshToken" => $_SESSION['refresh_token']], true);

        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            $_SESSION['auth_token'] = $data['accessToken'] ?? null;
            if (isset($data['refreshToken'])) {
                $_SESSION['refresh_token'] = $data['refreshToken'];
            }
            return true;
        }
        return false;
    }

    public function register(string $username, string $password, string $email): bool
    {
        $response = $this->postUrl($this->apiUrl . "auth/register", [
            "email" => $email, "password" => $password, "username" => $username, ]);

        return $response !== false && ($this->lastHttpCode === 200 || $this->lastHttpCode === 201);
    }

    public function logout(): void
    {
        $this->lastHttpCode = null;
        session_unset();
        session_destroy();
    }

    public function getHost(): string
    {
        $response = $this->getUrl($this->apiUrl . "user/me");
        if ($response !== false && $this->lastHttpCode === 200) {
            $data = json_decode($response, true);
            $url = $data['url'] ?? '';
            $url = preg_replace('#^https?://#i', '', $url);
            return $url;
        }
        return '';

    }
}
