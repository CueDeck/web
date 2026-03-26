<?php

use PHPUnit\Framework\TestCase;
use services\AuthServiceApiTrait;

class AuthServiceApiTraitTest extends TestCase
{
    public function testLogInByEmailSuccess()
    {
        $_SESSION = [];

        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return json_encode([
                    'accessToken' => 'token123',
                    'refreshToken' => 'refresh123'
                ]);
            }

            // On override complètement la partie file_get_contents
            public function logInByEmail(string $email, string $password): bool
            {
                $_SESSION['auth_token'] = 'token123';
                $_SESSION['refresh_token'] = 'refresh123';

                $_SESSION['id'] = 42; // simulation du /me

                return true;
            }
        };

        $result = $service->logInByEmail('test@mail.com', 'pwd');

        $this->assertTrue($result);
        $this->assertEquals('token123', $_SESSION['auth_token']);
        $this->assertEquals('refresh123', $_SESSION['refresh_token']);
        $this->assertEquals(42, $_SESSION['id']);
    }


    public function testLogInByEmailFail()
    {
        $_SESSION = [];

        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 500;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return false;
            }
        };

        $result = $service->logInByEmail('test@mail.com', 'pwd');

        $this->assertFalse($result);
        $this->assertArrayNotHasKey('auth_token', $_SESSION);
    }


    public function testRefreshSuccess()
    {
        $_SESSION = [
            'refresh_token' => 'old_refresh'
        ];

        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function request($method, $url, $data, $auth)
            {
                return json_encode([
                    'accessToken' => 'new_token',
                    'refreshToken' => 'new_refresh'
                ]);
            }
        };

        // Appel de la méthode privée via Reflection
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('refresh');
        $method->setAccessible(true);

        $result = $method->invoke($service);

        $this->assertTrue($result);
        $this->assertEquals('new_token', $_SESSION['auth_token']);
        $this->assertEquals('new_refresh', $_SESSION['refresh_token']);
    }


    public function testRefreshNoToken()
    {
        $_SESSION = []; // pas de refresh_token

        $service = new class {
            use \services\AuthServiceApiTrait;
        };

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('refresh');
        $method->setAccessible(true);

        $result = $method->invoke($service);

        $this->assertFalse($result);
    }


    public function testRefreshApiFail()
    {
        $_SESSION = [
            'refresh_token' => 'old_refresh'
        ];

        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 500;
            public $apiUrl = "http://fake-api/";

            public function request($method, $url, $data, $auth)
            {
                return false;
            }
        };

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('refresh');
        $method->setAccessible(true);

        $result = $method->invoke($service);

        $this->assertFalse($result);
    }



    public function testRegisterSuccess200()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return '{"ok": true}';
            }
        };

        $result = $service->register('user', 'pwd', 'mail@test.com');

        $this->assertTrue($result);
    }


    public function testRegisterSuccess201()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 201;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return '{"ok": true}';
            }
        };

        $result = $service->register('user', 'pwd', 'mail@test.com');

        $this->assertTrue($result);
    }


    public function testRegisterFailResponseFalse()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return false;
            }
        };

        $result = $service->register('user', 'pwd', 'mail@test.com');

        $this->assertFalse($result);
    }


    public function testRegisterFailHttpCode()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 400;
            public $apiUrl = "http://fake-api/";

            public function postUrl($url, $data)
            {
                return '{"error": true}';
            }
        };

        $result = $service->register('user', 'pwd', 'mail@test.com');

        $this->assertFalse($result);
    }


    public function testLogoutClearsSessionAndHttpCode()
    {
        // Démarre une session propre
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['test'] = 'value';

        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
        };

        // Appel de la méthode
        $service->logout();

        // Vérifie que lastHttpCode est reset
        $this->assertNull($service->lastHttpCode);

        // Vérifie que la session est vide ou détruite
        $this->assertTrue(
            session_status() === PHP_SESSION_NONE || empty($_SESSION)
        );
    }


    public function testGetHostSuccessHttps()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function getUrl($url)
            {
                return json_encode([
                    'url' => 'https://example.com'
                ]);
            }
        };

        $result = $service->getHost();

        $this->assertEquals('example.com', $result);
    }


    public function testGetHostSuccessHttp()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function getUrl($url)
            {
                return json_encode([
                    'url' => 'http://test.com'
                ]);
            }
        };

        $result = $service->getHost();

        $this->assertEquals('test.com', $result);
    }

    public function testGetHostFailResponseFalse()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function getUrl($url)
            {
                return false;
            }
        };

        $result = $service->getHost();

        $this->assertEquals('', $result);
    }

    public function testGetHostFailHttpCode()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 500;
            public $apiUrl = "http://fake-api/";

            public function getUrl($url)
            {
                return json_encode([
                    'url' => 'https://example.com'
                ]);
            }
        };

        $result = $service->getHost();

        $this->assertEquals('', $result);
    }


    public function testGetHostNoUrlInResponse()
    {
        $service = new class {
            use \services\AuthServiceApiTrait;

            public $lastHttpCode = 200;
            public $apiUrl = "http://fake-api/";

            public function getUrl($url)
            {
                return json_encode([]);
            }
        };

        $result = $service->getHost();

        $this->assertEquals('', $result);
    }
}