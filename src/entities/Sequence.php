<?php
namespace entities;

class Sequence extends Contener
{
    private string $dateCreation;
    private string $dateLastModif;
    private int $place;

    public function __construct(
        int $id,
        string $name,
        string $dateCreation,
        string $dateLastModif,
        int $place,
        array $elements = []
    )
    {
        parent::__construct($id, $name, $elements);
        $this->setDateCreation($dateCreation);
        $this->setDateLastModif($dateLastModif);
        $this->setPlace($place);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) {
            if ($element instanceof Scene) {
                $this->elements[] = $element;
            }
        }
    }

    public function getDateCreation(): string
    {
        return $this->dateCreation;
    }

    public function setDateCreation(string $dateCreation): void
    {
        $this->dateCreation = $dateCreation;
    }

    public function getDateLastModif(): string
    {
        return $this->dateLastModif;
    }

    public function setDateLastModif(string $dateLastModif): void
    {
        $this->dateLastModif = $dateLastModif;
    }

    public function getPlace(): int
    {
        return $this->place;
    }

    public function setPlace(int $place): void
    {
        $this->place = $place;
    }
}
