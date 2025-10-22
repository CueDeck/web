<?php

namespace models;

use entities\User;
use gateways\UserGateway;
use config\Connection;

class UserModel{

    private $gateway;

    /**
     * Constructor for UserModel class
     * 
     * This function constructs a new UserModel by creating a UserGateway object
     * which is used to interact with the database.
     * 
     * The UserGateway object is created with a Connection object which is used
     * to connect to the database.
     * 
     */
    public function __construct() { 
        global $dsn, $user, $passwd; 
        $this->gateway = new UserGateway(new Connection($dsn,$user,$passwd)); 
    }

    /**
     * Register a new user in the database
     *
     * @param string $username The username of the user
     * @param string $email The email of the user
     * @param string $password The password of the user
     *
     * @return bool True if the user was successfully registered, false otherwise
     */
    public function register($username, $email, $password){
        $this->gateway->insertUser($username, $email, password_hash($password, PASSWORD_DEFAULT), false);
        return true;
    }

    /**
     * Log in a user using the given email and password
     *
     * @param string $email The email of the user
     * @param string $password The password of the user
     *
     * @return void
     */
    public function loginByEmail($email, $password) : bool{
        $hash = $this->getPassword($email);
        if (!empty($hash)) {
            if (password_verify($password, $hash)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Log in a user using the given username and password
     *
     * @param string $username The username of the user
     * @param string $password The password of the user
     *
     * @return bool True if the user was successfully logged in, false otherwise
     */
    public function loginByUsername($username, $password): bool{
        $user = $this->getUserByUsername($username);
        if(!empty($user[0])){
            return (bool)$this->loginByEmail($user[0]->getEmail(), $password);
        }
        return false;
    }


    /**
     * Returns an array containing a user associated with the given username.
     *
     * @param string $username The username to search for.
     *
     * @return array An array containing a user associated with the given username.
     */
    public function getUserByUsername(string $username): array
    {
        $result = $this->gateway->selectByUsername($username);
        $users = [];
        foreach ($result as $value)
        {
            $users[] = new User(
                $value['id'],
                $value['username'],
                $value['email'],
                $value['password'],
                $value['isAdmin']
            );
        }
        return $users;
    }

    /**
     * Get the password associated with the given email
     *
     * @param string $email The email of the user
     *
     * @return string The password associated with the given email
     */
    public function getPassword(string $email): string
    {
        $user = $this->gateway->selectByEmail($email);
        return isset($user[0]['password']) ? (string)$user[0]['password'] : '';
    }
    
    /**
     * Check if the current user is an administrator
     *
     * @return bool True if the current user is an administrator, false otherwise
     */
    public function isAdmin(): bool {
        return $_SESSION['role'] == 'admin';
    }

    /**
     * Check if the current user is an loged user
     *
     * @return bool True if the current user is an loged user, false otherwise
     */
    public function isUser(): bool {
        return $_SESSION['role'] == 'user';
    }

    public function asGoodId(int $id): bool {
        return $_SESSION['id'] == $id;
    }

    /**
     * Gets a user by their email.
     *
     * @param string $email The email to search for.
     *
     * @return array An array of a user associated with the given email.
     */
    public function getUserByEmail(string $email): array
    {
        $result = $this->gateway->selectByEmail($email);
        $users = [];
        foreach ($result as $value)
        {
            $users[] = new User(
                $value['id'],
                $value['username'],
                $value['email'],
                $value['password']
            );
        }
        return $users;
    }


    /**
     * Gets a user by their id.
     *
     * @param int $id The id of the user to get.
     *
     * @return array An array of a user associated with the given id.
     */
    public function getUserById(int $id): array
    {
        $result = $this->gateway->selectById($id);
        $users = [];
        foreach ($result as $value)
        {
            $users[] = new User(
                $value['id'],
                $value['username'],
                $value['email'],
                $value['password']
            );
        }
        return $users;
    }

    public function deleteUser(int $id): void {
        $this->gateway->deleteById($id);
    }

    public function updatePassword(int $id, string $password): void {
        $this->gateway->updatePasswordById($id, $password);
    }

    public function getUsersByPage($offset, $limit): array {
        $result = $this->gateway->getUsersByPage($offset, $limit);
        $users = [];
        foreach ($result as $value)
        {
            $users[] = new User(
                $value['id'],
                $value['username'],
                $value['email'],
                $value['password']
            );
        }
        return $users;
    }

    public function getNbUsers(): int {
        return $this->gateway->countUsers();
    }

    public function setRole(User $user): void {
        if ($user->isAdmin()) {
            $_SESSION['role'] = 'admin';
        } else {
            $_SESSION['role'] = 'user';
        }
        $_SESSION['id'] = $user->getId();
    }
}