<?php
namespace services;

use factories\SpectacleFactory;

trait SpectacleServiceApiTrait
{
    public function getAllSpectacles(int $index, int $count): array
    {
        $response = $this->getUrl(
            $this->apiUrl . "spectacle?id=" . $_SESSION['id'] . "&index=$index&count=$count"
        );
        if ($response === false) {
            return [];
        }
        $factory = new SpectacleFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $items = $data['items'];
            $spectacles = array_map(function($item) use ($factory) {
                return $factory->create($item);
            }, $items);
        } else {
            $spectacles = [];
        }
        return $spectacles;
    }

    public function getCountSpectacles(): int
    {
        $response = $this->getUrl($this->apiUrl . "spectacle/count");
        if ($response === false) {
            return 0;
        }
        return (int)$response;
    }

    public function getSpectacleById(int $id)
    {
        $response = $this->getUrl($this->apiUrl . "spectacle/$id");
        if (!$response === false) {
            $factory = new SpectacleFactory();
            $data = json_decode($response, true);
            if (!empty($data)) {
                return $factory->create($data);
            }
        }
        return null;

    }

    public function postSpectacle(string $name): string|bool
    {
        $response = $this->postUrl($this->apiUrl . "spectacle?idUser=$_SESSION[id]", [
            '$type' => "Spectacle",
            "name" => $name,
            "elements" => []
        ]);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putSpectacle(int $id, string $name): void
    {
        $this->putUrl($this->apiUrl . "spectacle/$id", [
            "name" => $name
        ]);
    }

    public function deleteSpectacle(int $id): void
    {
        $this->deleteUrl($this->apiUrl . "spectacle/$id");
    }

    public function postFixtureToSpectacle(int $idSpectacle, int $idMode, int $address): void
    {
        $this->postUrl(
            $this->apiUrl . "spectacle/$idSpectacle/fixture?idMode=$idMode&address=$address",
            []
        );
    }

    public function deleteFixtureFromSpectacle(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "spectacle/fixture/$idFixture");
    }

    public function updateSpectacleOrder(int $idSpectacle, array $orderedIds): void
    {
        $this->putUrl($this->apiUrl . "spectacle/$idSpectacle/order", $orderedIds
        );
    }

}
