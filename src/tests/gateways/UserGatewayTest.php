<?php



use PHPUnit\Framework\TestCase;
use config\Connection;
use gateways\UserGateway;

class UserGatewayTest extends TestCase
{
    private $connectionMock;
    private $gateway;

    protected function setUp(): void
    {
        $this->connectionMock = $this->createMock(Connection::class);
        
        $this->gateway = new UserGateway($this->connectionMock);
    }

    public function testPostUserSendsCorrectQueryAndParameters()
    {
        $username = "Alice";
        $email = "alice@example.com";
        $password = "password123";
        $expectedId = 42;

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->equalTo("INSERT INTO User VALUES (null, :email, :username, :password, 0)"),
                $this->equalTo([
                    ':username' => [$username, PDO::PARAM_STR],
                    ':email' => [$email, PDO::PARAM_STR],
                    ':password' => [$password, PDO::PARAM_STR]
                ])
            );

        $result = $this->gateway->postUser($username, $email, $password);

    }



    public function testGetUserByUsernameReturnsUserData()
    {
        $fakeUser = [
            'id' => 1,
            'email' => 'test@example.com',
            'username' => 'dev_user',
            'isAdmin' => 0
        ];

        $usernameInput = "dev_user";

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT id, email, username, isAdmin FROM User"),
                $this->equalTo([':username' => [$usernameInput, PDO::PARAM_STR]])
            );

        $this->connectionMock->expects($this->once())
            ->method('getResults')
            ->willReturn($fakeUser);

        $result = $this->gateway->getUserByUsername($usernameInput);

        $this->assertIsArray($result);
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals(1, $result['id']);
    }


    public function testGetUserByEmailReturnsCorrectData()
    {
        $emailInput = "bob@example.com";
        $fakeDbResult = [
            [
                'id' => 12,
                'email' => 'bob@example.com',
                'username' => 'BobLennon',
                'isAdmin' => 1
            ]
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("WHERE email = :email"),
                $this->equalTo([':email' => [$emailInput, PDO::PARAM_STR]])
            );

        $this->connectionMock->method('getResults')
            ->willReturn($fakeDbResult);

        $result = $this->gateway->getUserByEmail($emailInput);

        $this->assertCount(1, $result);
        $this->assertEquals('BobLennon', $result[0]['username']);
        $this->assertEquals(12, $result[0]['id']);
    }


    public function testGetPasswordHashReturnsHashWhenUserExists()
    {
        $username = "chef_cuistot";
        $hashedPassword = "$2y$10$abcdefghijklmnopqrstuv";

        $fakeDbResult = [
            ['password' => $hashedPassword]
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("SELECT password FROM User"),
                $this->equalTo([':username' => [$username, PDO::PARAM_STR]])
            );

        $this->connectionMock->method('getResults')
            ->willReturn($fakeDbResult);

        $result = $this->gateway->getPasswordHashByUsername($username);

        $this->assertEquals($hashedPassword, $result);
    }

    public function testGetPasswordHashReturnsNullWhenUserDoesNotExist()
    {
        $this->connectionMock->method('getResults')
            ->willReturn([]);

        $result = $this->gateway->getPasswordHashByUsername("user_fantome");

        $this->assertNull($result);
    }


    public function testGetPasswordHashByEmailReturnsHash()
    {
        $email = "test@domain.com";
        $fakeHash = password_hash("mon_super_password", PASSWORD_BCRYPT);

        $fakeDbResult = [
            ['password' => $fakeHash]
        ];

        $this->connectionMock->expects($this->once())
            ->method('executeQuery')
            ->with(
                $this->stringContains("WHERE email = :email"),
                $this->equalTo([':email' => [$email, PDO::PARAM_STR]])
            );

        $this->connectionMock->method('getResults')
            ->willReturn($fakeDbResult);

        $result = $this->gateway->getPasswordHashByEmail($email);

        $this->assertEquals($fakeHash, $result);
    }

    public function testGetPasswordHashByEmailReturnsNullIfNotFound()
    {
        $this->connectionMock->method('getResults')
            ->willReturn([]);

        $result = $this->gateway->getPasswordHashByEmail("unknown@test.com");

        $this->assertNull($result);
    }
}
