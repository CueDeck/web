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

        if (!empty($this->getUserByEmail($email)[0])) {
            return false;
        }
        $id = count($this->gateway->selectAll()) + 1;

        $this->gateway->insertUser($id, $username, $email, password_hash($password, PASSWORD_DEFAULT), false);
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
    public function login($email, $password){
        $hash = $this->getPassword($email);

        if (!empty($hash[0]['password'])) {
            if (password_verify($password, $hash[0]['password'])) {
                $user = $this->getUserByEmail($email)[0];

                $_SESSION['user'] = new User($user['id'], $user['username'], $user['email'], $user['password']);
            }
        }
    }

    /**
     * Get the password associated with the given email
     *
     * @param string $email The email of the user
     *
     * @return array The password associated with the given email
     */
    public function getPassword(string $email): string
    {
        $user = $this->gateway->selectByEmail($email);
        return !empty($user[0]['password']) ? $user[0]['password'] : '';
    }
    
    /**
     * Check if the current user is an administrator
     *
     * @return bool True if the current user is an administrator, false otherwise
     */
    public function isAdmin(): bool {
        return $_SESSION['user']->isAdmin() == true;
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
}