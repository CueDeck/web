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

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function setIsAdmin(bool $isAdmin): void
    {
        $this->isAdmin = $isAdmin;
    }

    public function getElements(): array
    {
        return $this->elements;
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element)
        {
            if ($element instanceof Element)
            {
                $this->elements[] = $element;
            }
        }
    }
}