<?php
namespace entities;

class User {
    private int $id;
    private string $username;
    private string $email;
    private bool $isAdmin;
    private array $elements;

    public function __construct(int $id, string $username, string $email, bool $isAdmin = false, array $elements = [])
    {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->isAdmin = $isAdmin;
        $this->elements = $elements;
    }
}