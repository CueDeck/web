<?php
namespace entities;

class Sequence extends Element{
    private string $dateCreation;
    private string $datelastModif;
    private array $scenes=[];

    public function __construct(int $id, string $name, string $dateCreation, string $datelastModif, array $scenes){
        $this->id = $id;
        $this->name = $name;
        $this->dateCreation = $dateCreation;
        $this->dateLastModif = $datelastModif;
    }  
}