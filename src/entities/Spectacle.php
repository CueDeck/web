<?php
namespace entities;

class Spectacle extends Contener 
{

    public function __construct(int $id, string $name, array $elements = [])
    {
        parent::__construct($id, $name, $elements);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) 
        {
            if ($element instanceof Sequence) 
            {
                $this->elements[] = $element;
            }
        }
    }
}