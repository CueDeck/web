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
    public function getDateCreation() { return $this->dateCreation; }

    public function getDateLastModif() { return $this->dateLastModif; }
    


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
     * @param mixed $dateCreation
     */
    public function setDateCreation($dateCreation) { $this->dateCreation = $dateCreation; }

    public function setDateLastModif($dateLastModif) { $this->dateLastModif = $dateLastModif; }

    private $id;
    private $name;
    private $dateCreation;
    private $dateLastModif;

    /**
     * @param $id
     * @param $name
     * @param $dateCreation
     */
    public function __construct($id, $name, $dateCreation, $dateLastModif)
    {
        $this->id = $id;
        $this->name = $name;
        $this->dateCreation = $dateCreation;
        $this->dateLastModif = $dateLastModif;
    }
}

?>