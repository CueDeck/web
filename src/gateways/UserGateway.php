<?php
namespace gateways;

use config\Connection;
use PDO;

class UserGateway extends Gateway
{

    private const string USERNAME = ":username";
    private const string EMAIL = ":email";

    public function __construct(Connection $co)
    {
        parent::__construct($co);
    }

    public function postUser(string $username, string $email, string $password)
    {
        $query = "INSERT INTO User VALUES (null, :email, :username, :password, 0)";
        $this->co->executeQuery($query, 
        [self::USERNAME => [$username, PDO::PARAM_STR],
         self::EMAIL => [$email, PDO::PARAM_STR],
         ':password' => [$password, PDO::PARAM_STR]]);
        return $this->getLastInsertedId();
    }

    public function getUserByUsername(string $username)
    {
        $query = "SELECT id, email, username, isAdmin FROM User WHERE username = :username";
        $this->co->executeQuery($query, 
        [self::USERNAME => [$username, PDO::PARAM_STR]]);
        return $this->co->getResults();
    }

    public function getUserByEmail(string $email)
    {
        $query = "SELECT id, email, username, isAdmin FROM User WHERE email = :email";
        $this->co->executeQuery($query, 
        [self::EMAIL => [$email, PDO::PARAM_STR]]);
        return $this->co->getResults();
    }

    public function getPasswordHashByUsername(string $username)
    {
        $query = "SELECT password FROM User WHERE username = :username";
        $this->co->executeQuery($query, 
        [self::USERNAME => [$username, PDO::PARAM_STR]]);
        $result = $this->co->getResults();
        return $result[0]['password'] ?? null;
    }

    public function getPasswordHashByEmail(string $email)
    {
        $query = "SELECT password FROM User WHERE email = :email";
        $this->co->executeQuery($query, 
        [self::EMAIL => [$email, PDO::PARAM_STR]]);
        $result = $this->co->getResults();
        return $result[0]['password'] ?? null;
    }
}