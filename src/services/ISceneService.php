<?php
namespace services;

interface ISceneService {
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
    public function getValuesConfigScene(int $idScene): array; //renvoit une adresse, une valeur , un numChannel et isTechnical
}