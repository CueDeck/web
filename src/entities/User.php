<?php

namespace entities;

/**
 * Class User
 * @author Inès Delinac
 *
 * This class represents a user entity with properties such as id, username, email, password, and isAdmin.
 */
Class User{
    private int $id;
    private string $username;
    private string $email;
    private string $password;
    private bool $isAdmin;


    /**
     * Constructs a new User object.
     *
     * @param int $id The id of the user.
     * @param string $username The username of the user.
     * @param string $email The email of the user.
     * @param string $password The password of the user.
     */
    public function __construct(int $id, string $username, string $email, string $password, bool $isAdmin = false)
    {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->password = $password;
        $this->isAdmin = $isAdmin;
    }

    /**
     * Gets the id of the user.
     *
     * @return int The id of the user.
     */
    public function getId(): int{
        return $this->id;
    }

    /**
     * Gets the username of the user.
     *
     * @return string The username of the user.
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * Gets the email of the user.
     *
     * @return string The email of the user.
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Gets the password associated with the current user.
     *
     * @return string The password associated with the current user.
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Sets the id of the current user.
     *
     * @param int $id The id to set.
     */
    public function setId(int $id): void{
        $this->id = $id;
    }

    /**
     * Sets the username of the current user.
     *
     * @param string $username The username to set.
     */
    public function setUsername(string $username): void
    {
        $this->username = $username;
    }


    /**
     * Sets the password associated with the current user.
     *
     * @param string $password The password to set.
     */
    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    /**
     * Sets whether the current user is an administrator or not.
     *
     * @param bool $isAdmin True if the current user is an administrator, false otherwise
     */
    public function setIsAdmin(bool $isAdmin): void
    {
        $this->isAdmin = $isAdmin;
    }

        /**
     * Checks if the current user is an administrator.
     *
     * @return bool True if the current user is an administrator, false otherwise
     */
    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

}