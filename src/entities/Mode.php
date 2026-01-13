<?php
namespace entities;

class Mode extends Contener 
{

    public function __construct(int $id, string $name, array $elements = [])
    {
        parent::__construct($id, $name, $elements);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element)
        {
            if ($element instanceof Channel)
            {
                $this->elements[] = $element;
            }
        }
    }

}