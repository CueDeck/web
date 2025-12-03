<?php
namespace entities;

class Sequence extends Contener {
    private string $dateCreation;
    private string $dateLastModif;

    public function __construct(int $id, string $name, string $dateCreation, string $dateLastModif, array $elements = [])
    {
        parent::__construct($id, $name, $elements);
        $this->setDateCreation($dateCreation);
        $this->setDateLastModif($dateLastModif);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) {
            if ($element instanceof Scene) {
                $this->elements[] = $element;
            }
        }
    }

    public function getDateCreation(): string {
        return $this->dateCreation;
    }

    public function setDateCreation(string $dateCreation): void {
        $this->dateCreation = $dateCreation;
    }

    public function getDateLastModif(): string {
        return $this->dateLastModif;
    }

    public function setDateLastModif(string $dateLastModif): void {
        $this->dateLastModif = $dateLastModif;
    }
}