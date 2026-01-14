<?php
namespace services;

interface ISpectacleService {
    public function getAllSpectacles(): array;
    public function getSpectacleById(int $id);
    public function postSpectacle(string $name): string|bool;
    public function putSpectacle(int $id, string $name): void;
    public function deleteSpectacle(int $id): void;
    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void;
    public function deleteFixtureFromSpectacle(int $idFixture): void;
    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void;

}