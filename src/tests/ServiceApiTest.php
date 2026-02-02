<?php

use PHPUnit\Framework\TestCase;
use services\ServiceApi;

class ServiceApiTest extends TestCase
{
    protected function setUp(): void
    {
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        $_SESSION['id'] = 1;
    }

    protected function tearDown(): void
    {
        if (isset($_SESSION['id'])) {
            unset($_SESSION['id']);
        }
    }

    public function testLogInByUsernameThrowsNotImplemented(): void
    {
        $svc = new ServiceApi();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Not implemented/i');
        $svc->logInByUsername('user', 'pass');
    }

    public function testNetworkDependentEndpointsAreSkipped(): void
    {
        $this->markTestSkipped('HTTP-based ServiceApi methods are integration tested elsewhere');
    }
}
