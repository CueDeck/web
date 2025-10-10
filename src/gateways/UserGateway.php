<?php

namespace gateways;

use entities\User;
use config\Connection;
use PDO;

/**
 * Class UserGateway
 * @author Inès Delinac
 *
 * This class provides methods to interact with the 'users' table in the database.
 */
class UserGateway
{
    private $co;

    /**
     * Constructor of the UserGateway class.
     *
     * This method initializes a new UserGateway object with a Connection object.
     *
     * @param Connection $co The Connection object to use to interact with the database.
     */
    function __construct(Connection $co)
    {
        $this->co = $co;
    }

    /**
     * Returns an array containing all users present in the DB
     *
     * @return array An array of users present in the DB
     */
    function selectAll(): array
    {
        $query = "SELECT * FROM users";
        $this->co->executeQuery($query);
        return $this->co->getResults();
    }

    /**
     * Returns an array containing the password associated with the given email.
     *
     * @param string $email The email to search for.
     * @return array An array containing the user associated with the given email.
     */
    function selectByEmail(string $email): array
    {
        $query = "SELECT * FROM users WHERE email = :email";
        $parameters = [
            ':email' => [$email, PDO::PARAM_STR]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults();
    }

    /**
     * Returns an array containing the user associated with the given id.
     *
     * @param int $id The id to search for.
     * @return array An array containing the user associated with the given id.
     */
    function selectById(int $id): array{
        $query = "SELECT * FROM users WHERE id = :id";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults();
    }

    /**
     * Returns an array containing the user associated with the given username.
     *
     * @param string $username The username to search for.
     * @return array An array containing the user associated with the given username.
     */
    public function selectByUsername(string $username): array
    {
        $query = "SELECT * FROM users WHERE username = :username";
        $parameters = [
            ':username' => [$username, PDO::PARAM_STR]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults();
    }

    /**
     * Returns an array containing all users with the given admin status or not.
     *
     * @param bool $isAdmin Whether to search for admins or not.
     * @return array An array containing all users with the given admin status.
     */
    function selectByType(bool $isAdmin): array{
        $query = "SELECT * FROM users WHERE isAdmin = :isAdmin";
        $parameters = [
            ':isAdmin' => [$isAdmin, PDO::PARAM_BOOL]
        ];
        $this->co->executeQuery($query, $parameters);
        return $this->co->getResults();
    }

    /**
     * Inserts a user into the database.
     *
     * @param int $id The id to insert.
     * @param string $username The username to insert.
     * @param string $email The email to insert.
     * @param string $password The password to insert.
     * @param bool $isAdmin Whether the user is an admin or not.
     */
    function insertUser(int $id, string $username, string $email, string $password, bool $isAdmin)
    {
        $query = "INSERT INTO users (id,username, email, password, isAdmin) VALUES (:id,:username, :email, :password, :isAdmin)";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT],
            ':username' => [$username, PDO::PARAM_STR],
            ':email' => [$email, PDO::PARAM_STR],
            ':password' => [$password, PDO::PARAM_STR],
            ':isAdmin' => [$isAdmin, PDO::PARAM_BOOL]
        ];

        $this->co->executeQuery($query, $parameters);
    }
}