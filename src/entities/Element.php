<?php
namespace entities;

abstract class Element{
    protected $id;
    protected $name;
    protected array $elements;

    public function __construct(int $id, string $name, array $elements)
    {
        $this->id = $id;
        $this->name = $name;
        $this->elements = $elements;
    }

}