<?php
namespace managers;

use gateways\UserGateway;
use config\Connection;


class AuthManager {
    private UserGateway $uGateway;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        $this->uGateway = new UserGateway(new Connection($dsn, $user, $passwd));
    }

    public function logInByEmail(string $email, string $password): bool
    {
        $pwHash = $this->uGateway->getPasswordHashByEmail($email);
        if ($pwHash && password_verify($password, $pwHash)) 
        {
            $this->logIn($email);
            return true;
        }
        return false;
    }

    private function logIn(string $username)
    {
        $user = $this->uGateway->getUserByEmail($username)[0];
        $_SESSION['id'] = $user['id'];
        if ($user['isAdmin']) 
        {
            $_SESSION['role'] = 'admin';  
        } else {
            $_SESSION['role'] = 'user';
        }
    }

    public function logInByUsername(string $username, string $password): bool 
    {
        $pwHash = $this->uGateway->getPasswordHashByUsername($username);
        if ($pwHash && password_verify($password, $pwHash))
        {
            $user = $this->uGateway->getUserByUsername($username)[0];
            $_SESSION['id'] = $user['id'];
            return true;
        }
        return false;
    }

    public function logout(): void 
    {
        session_unset();
        session_destroy();
        $_SESSION = [];
    }

    public function register(string $username, string $password, string $email): bool 
    {

        if (!empty($this->uGateway->getUserByUsername($username)) || !empty($this->uGateway->getUserByEmail($email)))
        {
            return false;
        }
        $this->uGateway->postUser($username, $email, password_hash($password, PASSWORD_BCRYPT));
        return true;
    }
}