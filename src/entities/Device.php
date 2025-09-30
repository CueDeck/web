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

    private $id;
    private $model;
    private $brand;
    private $address;

    /**
     * @param $id
     * @param $address
     * @param $brand
     * @param $model
     */
    public function __construct($id, $address, $brand, $model)
    {
        $this->id = $id;
        $this->address = $address;
        $this->brand = $brand;
        $this->model = $model;
    }
}