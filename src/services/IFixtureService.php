<?php
namespace services;

interface IFixtureService
{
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
    public function getValuesConfigSpectacleFixture(int $idFixture): array;
    public function importFixtureFromQlcFile(string $filePath): array;
    public function getChannelTypes(): array;
}
