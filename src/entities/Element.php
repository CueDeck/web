<?php
namespace entities;

abstract class Element
{
    protected int $id;

    public function getId(): int
    {
        return $this->id;
    }
}
