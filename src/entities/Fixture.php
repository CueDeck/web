<?php
namespace entities;

class Fixture extends Element{
    private string $model;
    private string $brand;
    private int $address;
    private array $channels = [];
    private bool $isOn;

    public function __construct($id, $address, $brand, $model, $name, $isOn, $channels = [])
    {
        $this->id = $id;
        $this->address = $address;
        $this->brand = $brand;
        $this->model = $model;
        $this->name = $name;
        $this->isOn = $isOn;
        $this->channels = $channels;
    }
}