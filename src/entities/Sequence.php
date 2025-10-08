<?php

namespace entities;

/**
 * @author Gabriel Chataigner
 */
class Sequence
{
    // GETTERS

    /**
     * @return mixed
     */
    public function getId() { return $this->id; }

    /**
     * @return mixed
     */
    public function getName() { return $this->name; }

    /**
     * @return mixed
     */
    public function getDate() { return $this->date; }

    


    // SETTERS
    /**
     * @param mixed $id
     */
    public function setId($id) { $this->id = $id; }

    /**
     * @param mixed $name
     */
    public function setName($name) { $this->name = $name; }

    /**
     * @param mixed $date
     */
    public function setDate($date) { $this->date = $date; }

    private $id;
    private $name;
    private $date;

    /**
     * @param $id
     * @param $name
     * @param $date
     */
    public function __construct($id, $name, $date)
    {
        $this->id = $id;
        $this->name = $name;
        $this->date = $date;
    }
}

?>