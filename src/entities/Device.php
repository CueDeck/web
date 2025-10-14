<?php

namespace entities;

/**
 * @author Gabriel COUDEL-KOUMBA
 */
class Device
{
    // GETTERS
    /**
     * @return mixed
     */
    public function getBrand() { return $this->brand; }

    /**
     * @return mixed
     */
    public function getId() { return $this->id; }

    /**
     * @return mixed
     */
    public function getModel() { return $this->model; }

    /**
     * @return mixed
     */
    public function getAddress() { return $this->address; }

    /**
     * @return mixed
     */
    public function getType() { return $this->type; }

    // SETTERS
    /**
     * @param mixed $brand
     */
    public function setBrand($brand) { $this->brand = $brand; }

    /**
     * @param mixed $model
     */
    public function setModel($model) { $this->model = $model; }

    /**
     * @param mixed $id
     */
    public function setId($id) { $this->id = $id; }

    /**
     * @param mixed $address
     */
    public function setAddress($address) { $this->address = $address; }

    /**
     * @param mixed $type
     */
    public function setType($type) { $this->type = $type; }

    private $id;
    private $model;
    private $brand;
    private $address;
    private $type;

    /**
     * @param $id
     * @param $address
     * @param $brand
     * @param $model
     */
    public function __construct($id, $address, $brand, $model, $type)
    {
        $this->id = $id;
        $this->address = $address;
        $this->brand = $brand;
        $this->model = $model;
        $this->type = $type;
    }
}