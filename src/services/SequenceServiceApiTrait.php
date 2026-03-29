<?php
namespace services;

use factories\SequenceFactory;

trait SequenceServiceApiTrait
{
        public function getSequencesPaginated(int $idSpectacle, int $offset, int $limit): array
    {
        $reponse = $this->getUrl($this->apiUrl . "sequence?id=$idSpectacle&index=$offset&count=$limit");
        if ($reponse === false) {
            return [];
        }
        $factory = new SequenceFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            $items = $data['items'];
            $sequences = [];
            $place = 0;
            foreach($items as $item){
                $item['dateCreation'] = $item['creationDate'];
                $item['dateLastModif'] = $item['lastModifiedDate'];
                $item['place'] = $place++;
                $sequences[$item['id']] = $factory->create($item);
            }
        } else {
            $sequences = [];
        }
        return $sequences;
    }

    public function getCountSequences(int $idSpectacle): int
    {
        $response = $this->getUrl($this->apiUrl . "sequence/count/$idSpectacle");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSequenceById(int $idSequence)
    {
        $reponse = $this->getUrl($this->apiUrl . "sequence/$idSequence");
        if (!$reponse === false) {
            $factory = new SequenceFactory();
            $data = json_decode($reponse, true);
            if (!empty($data)) {
                $data['dateCreation'] = $data['creationDate'];
                $data['dateLastModif'] = $data['lastModifiedDate'];
                return $factory->create($data);
            }
        }
    }

    public function postSequence(int $idSpectacle, array $sequenceData): void
    {
        $this->postUrl($this->apiUrl . "sequence?idSpectacle=$idSpectacle", $sequenceData);
    }

    public function putSequence(int $idSequence, array $sequenceData): void
    {
        $this->putUrl($this->apiUrl . "sequence/$idSequence", $sequenceData);
    }

    public function deleteSequence(int $idSequence): void
    {
        $this->deleteUrl($this->apiUrl . "sequence/$idSequence");
    }

    public function addSceneToSequence(int $idSequence, int $idScene, int $place): void
    {
        $this->postUrl($this->apiUrl . "sequence/$idSequence/scene?idScene=$idScene", []);
    }

    public function removeSceneFromSequence(int $idScene): void
    {
        $this->deleteUrl($this->apiUrl . "sequence/scene/$idScene");
    }

    public function updateSequenceOrder(int $idSequence, array $orderedIds): void
    {
        $url = rtrim($this->apiUrl, '/') . "/sequence/$idSequence/reorder";
        $this->putUrl($url, $orderedIds);
    }

}
