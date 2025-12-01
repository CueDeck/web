<?php
namespace gateways;

use config\Connection;
use PDO;

class UserGateway extends Gateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function post(array $user): bool{
        $query = "INSERT INTO User VALUES (:id, :username, :email, :password)";
        return $this->co->executeQuery($query, array(
            ':id' => array($user['id'], PDO::PARAM_INT),
            ':username' => array($user['username'], PDO::PARAM_STR),
            ':email' => array($user['email'], PDO::PARAM_STR),
            ':password' => array($user['password'], PDO::PARAM_STR)
        ));

    }

    public function getByEmail(string $email): array
    {
        $query = "SELECT * FROM users WHERE email = :email";
        $parameters = [
            ':email' => [$email, PDO::PARAM_STR]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults()[0];
    }

    public function getByUsername(string $username): array
    {
        $query = "SELECT * FROM users WHERE username = :username";
        $parameters = [
            ':username' => [$username, PDO::PARAM_STR]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults()[0];
    }



}