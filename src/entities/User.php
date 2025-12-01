<?php
namespace entities;

class User {
    private int $id;
    private string $username;
    private string $email;
    private string $password;
    private bool $isAdmin;
    private array $elements;

    public function __construct(int $id, string $username, string $email, string $password, bool $isAdmin = false, array $elements = [])
    {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->password = $password;
        $this->isAdmin = $isAdmin;
        $this->elements = $elements;
    }
}