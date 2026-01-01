<?php
namespace services;

use managers\SpectacleManager;
use managers\SequenceManager;
use managers\SceneManager;
use managers\FixtureManager;
use managers\ProcessManager;

class ServiceSql implements IService {


    // --- Spectacles ---
    public function getAllSpectacles(): array
    {
        $spectacleManager = new SpectacleManager();
        return $spectacleManager->getAllSpectacles();
    }

    public function getSpectacleById(int $id)
    {
        $spectacleManager = new SpectacleManager();
        return $spectacleManager->getSpectacleById($id);
    }

    public function postSpectacle(string $name): string|bool
    {
        $spectacleManager = new SpectacleManager();
        return $spectacleManager->postSpectacle($name);
    }

    public function putSpectacle(int $id, string $name): void
    {
        $spectacleManager = new SpectacleManager();
        $spectacleManager->putSpectacle($id, $name);
    }

    public function deleteSpectacle(int $id): void
    {
        $spectacleManager = new SpectacleManager();
        $spectacleManager->deleteSpectacle($id);
    }

    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): string|bool
    {
        $spectacleManager = new SpectacleManager();
        return $spectacleManager->postFixtureToSpectacle($idSpectacle, $idMode, $address);
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $spectacleManager = new SpectacleManager();
        $spectacleManager->deleteFixtureFromSpectacle($idFixture);
    }

    // --- Fixtures ---
    public function getFixturePaginated(int $offset, int $limit): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getPaginated($offset, $limit);
    }

    public function getFixtureById(int $idFixture): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getById($idFixture);
    }

    public function getAllModesByFixture(int $idFixture): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getAllModes($idFixture);
    }

    public function getCountFixtures(): int
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getCount();
    }

    public function getFixturesBySpectacle(int $idSpectacle): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getFixturesBySpectacleId($idSpectacle);
    }

    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getFixtureNotInScene($idScene, $idSpectacle);
    }

    public function getFixtureInScene(int $idScene): array
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->getFixtureInScene($idScene);
    }

    public function postFixture(array $fixtureData): string|bool
    {
        $fixtureManager = new FixtureManager();
        return $fixtureManager->postFixture($fixtureData);
    }

    public function putFixture(int $idFixture, array $fixtureData): void
    {
        $fixtureManager = new FixtureManager();
        $fixtureManager->putFixture($idFixture, $fixtureData);
    }

    public function deleteFixture(int $idFixture): void
    {
        $fixtureManager = new FixtureManager();
        $fixtureManager->deleteFixture($idFixture);
    }

    // --- Séquences ---
    public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $sequenceManager = new SequenceManager();
        return $sequenceManager->getPaginated($idSpectacle, $offset, $limit);
    }

    public function getCountSequences(int $idSpectacle): int
    {
        $sequenceManager = new SequenceManager();
        return $sequenceManager->getCount($idSpectacle);
    }

    public function getSequenceById(int $idSequence)
    {
        $sequenceManager = new SequenceManager();
        return $sequenceManager->getSequenceById($idSequence);
    }

    public function postSequence(int $idSpectacle, array $sequenceData): string|bool
    {
        $sequenceManager = new SequenceManager();
        return $sequenceManager->postSequence($idSpectacle, $sequenceData);
    }

    public function putSequence(int $idSequence, array $sequenceData): void
    {
        $sequenceManager = new SequenceManager();
        $sequenceManager->putSequence($idSequence, $sequenceData);
    }

    public function deleteSequence(int $idSequence): void
    {
        $sequenceManager = new SequenceManager();
        $sequenceManager->deleteSequence($idSequence);
    }

    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        $sequenceManager = new SequenceManager();
        $sequenceManager->addSceneToSequence($idSequence, $idScene, $place);
    }

    public function removeSceneFromSequence(int $idScene): void
    {
        $sequenceManager = new SequenceManager();
        $sequenceManager->removeSceneFromSequence($idScene);
    }

    public function updateSequenceOrder(int $idSequence, array $orderedIds): void {
        $sequenceManager = new SequenceManager();
        foreach ($orderedIds as $place => $idScene) {
            $sequenceManager->updateScenePlaceInSequence((int)$idScene, $place);
        }
    }

    public function runSequence(int $idSequence, bool $force = false): array
    {
        throw new \Exception("Not implemented yet");
    }

    // --- Scènes ---
    public function getScenesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $sceneManager = new SceneManager();
        return $sceneManager->getPaginated($idSpectacle, $offset, $limit);
    }

    public function getSceneById(int $idScene)
    {
        $sceneManager = new SceneManager();
        return $sceneManager->getSceneById($idScene);
    }

    public function getDetailScene(int $idScene): array
    {
        $sceneManager = new SceneManager();
        return $sceneManager->getDetailScene($idScene);
    }

    public function getCountScenes(int $idSpectacle): int
    {
        $sceneManager = new SceneManager();
        return $sceneManager->getCount($idSpectacle);
    }

    public function getScenesBySequence(int $idSequence): array
    {
        $sequenceManager = new SequenceManager();
        return $sequenceManager->getBySequenceId($idSequence);
    }

    public function postScene(int $idSpectacle, array $scene): string|bool
    {
        $sceneManager = new SceneManager();
        return $sceneManager->postScene($idSpectacle, $scene);
    }

    public function putScene(int $idScene, array $scene): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->putScene($idScene, $scene);
    }

    public function deleteScene(int $idScene): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->deleteScene($idScene);
    }

    public function postFixtureToScene(int $idScene, int $idFixture, int $idMode): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->postFixtureToScene($idScene, $idFixture, $idMode);
    }

    public function removeFixtureFromScene(int $idScene, int $idSpectacleFixture): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->removeFixtureFromScene($idScene, $idSpectacleFixture);
    }

    public function updateConfig(int $idScene, array $configs): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->updateConfig($idScene, $configs);
    }

    public function updateScene(int $idScene, array $scene)
    {
        $sceneManager = new SceneManager();
        $sceneManager->updateScene($idScene, $scene);
    }

    public function runScene(int $idScene): void
    {
        $sceneManager = new SceneManager();
        $sceneManager->runScene($idScene);
    }


}