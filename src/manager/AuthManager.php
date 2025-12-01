<?php
namespace manager;

use config\Connection;
use entities\User;
use gateways\UserGateway;
use factory\IFactory;
use factory\UserFactory;

class AuthManager{

    private UserGateway $gateway;
    private IFactory $factory;

    public function __construct()
    {  
        global $dsn, $user, $passwd;

        $this->gateway = new UserGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new UserFactory();
    }

    public function asGoodId(int $userId): bool{
        return $userId == $_SESSION['id'];
    }

    public function loginByEmail(string $email, string $password): User|null {
        $user = $this->gateway->getByEmail($email);
        if(!empty($user)){
            if (password_verify($password, $user['password'])){
                return $this->factory->create($user);
            }
        }
        return null;
    }

    public function loginByUsername(string $username, string $password): User|null {
        $user = $this->gateway->getByUsername($username);
        if(!empty($user)){
            if (password_verify($password, $user['password'])){
                return $this->factory->create($user);
            }
        }
        return null;
    }

    public function isAdmin(): bool {
        return $_SESSION['role'] == 'admin';
    }

    public function isUser(): bool {
        return $_SESSION['role'] == 'user';
    }


}