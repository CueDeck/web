<?php
namespace entities;

class Sequence extends Element{
    private string $dateCreation;
    private string $dateLastModif;

    public function __construct(int $id, string $name, string $dateCreation, string $dateLastModif, array $scenes=[]){
        $this->id = $id;
        $this->name = $name;
        $this->dateCreation = $dateCreation;
        $this->dateLastModif = $dateLastModif;
        $this->elements = $scenes;
    }  
}