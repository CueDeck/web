<?php
namespace services;

interface ISequenceService {
    public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array;
    public function getCountSequences(int $idSpectacle): int;
    public function getSequenceById(int $idSequence);
    public function postSequence(int $idSpectacle, array $sequenceData): void;
    public function putSequence(int $idSequence, array $sequenceData): void;
    public function deleteSequence(int $idSequence): void;
    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void;
    public function removeSceneFromSequence(int $idScene): void;
    public function updateSequenceOrder(int $idSequence, array $orderedIds): void;    
}