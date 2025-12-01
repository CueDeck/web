<?php
namespace entities;

class Scene extends Element{
    private int $duree;
    private int $fadeOut;
    private int $fadeIn;
    private int $intensite;
    private string $date;

    public function __construct(int $id, string $name, string $date, int $duree = 0, int $fadeIn=0, int $fadeOut = 0, int $intensite = 255, array $fixtures=[]){
        $this->id = $id;
        $this->name = $name;
        $this->duree = $duree;
        $this->fadeIn = $fadeIn;
        $this->fadeOut = $fadeOut;
        $this->intensite = $intensite;
        $this->date = $date;
        $this->elements = $fixtures;
    }

}