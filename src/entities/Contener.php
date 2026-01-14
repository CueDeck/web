<?php
namespace entities;

abstract class Contener extends Element
{
    protected string $name;
    protected array $elements;

    public function __construct(int $id, string $name, array $elements = [])
    {
        $this->id = $id;
        $this->setName($name);
        $this->setElements($elements);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getElements(): array
    {
        return $this->elements;
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) 
        {
            if ($element instanceof Element) 
            {
                $this->elements[] = $element;
            }
        }
    }
}