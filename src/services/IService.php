<?php
namespace services;

interface IService {
    // --- Spectacles ---
    public function getAllSpectacles(): array;
    public function getSpectacleById(int $id);
    public function postSpectacle(string $name): string|bool;
    public function putSpectacle(int $id, string $name): void;
    public function deleteSpectacle(int $id): void;
    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void;
    public function deleteFixtureFromSpectacle(int $idFixture): void;
    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void;

    // --- Fixtures ---
    public function getFixturePaginated(int $offset, int $limit): array;
    public function getFixtureById(int $idFixture): array;
    public function getAllModesByFixture(int $idFixture): array;
    public function getCountFixtures(): int;
    public function getFixturesBySpectacle(int $idSpectacle): array;
    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array;
    public function getFixtureInScene(int $idScene): array;
    public function postFixture(array $fixtureData): string|bool;
    public function putFixture(int $idFixture, array $fixtureData): void;
    public function deleteFixture(int $idFixture): void;
    public function getFixtureSpectacleConfig(int $idSpectacleFixture): array;
    public function putFixtureConfig(int $idSpectacleFixture, array $configs): void;
    public function runFixtureTest(int $idSpectacleFixture): void;

    // --- Séquences ---
    public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array;
    public function getCountSequences(int $idSpectacle): int;
    public function getSequenceById(int $idSequence);
    public function postSequence(int $idSpectacle, array $sequenceData): void;
    public function putSequence(int $idSequence, array $sequenceData): void;
    public function deleteSequence(int $idSequence): void;
    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void;
    public function removeSceneFromSequence(int $idScene): void;
    public function updateSequenceOrder(int $idSequence, array $orderedIds): void;    

    // --- Scènes ---
    public function getScenesPaginated(int $idSpectacle, int $offset, int $limit): array;
    public function getSceneById(int $idScene);
    public function getDetailScene(int $idScene): array;
    public function getCountScenes(int $idSpectacle): int;
    public function getScenesBySequence(int $idSequence): array;
    public function postScene(int $idSpectacle, array $scene): string|bool;
    public function putScene(int $idScene, array $scene): void;
    public function deleteScene(int $idScene): void;
    public function postFixtureToScene(int $idScene, int $idFixture, int $idMode): void;
    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void;
    public function updateConfig(int $idScene, array $configs): void;
    public function updateScene(int $idScene, array $scene);
    public function runScene(int $idScene): void;

    // --- Authentification ---
    public function logInByEmail(string $email, string $password): bool;
    public function logInByUsername(string $username, string $password): bool;
    public function register(string $username, string $password, string $email): bool;
    public function logout(): void;
}