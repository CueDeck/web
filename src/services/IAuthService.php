<?php
namespace services;

interface IAuthService
{
    public function logInByEmail(string $email, string $password): bool;
    public function logInByUsername(string $username, string $password): bool;
    public function register(string $username, string $password, string $email): bool;
    public function logout(): void;
    public function getHost(): string;
}
