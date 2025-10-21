<?php 
namespace entities;

/**
 * @author Eliot CHIEZE
 */
class Scene{
    private ?int $id;
    private string $nom;
    private int $durée;
    private int $fadeOut;
    private int $fadeIn;
    private int $intensité;
    private string $date;
    
    public function __construct(?int $id, string $nom, string $date, int $durée = 0, int $fadeIn=0, int $fadeOut = 0, int $intensité = 255){
        $this->id = $id;
        $this->setNom($nom);
        $this->setDurée($durée);
        $this->setFadeIn($fadeIn);
        $this->setFadeOut($fadeOut);
        $this->setIntensité($intensité);
        $this->setDate($date);
    }

    /**
     * Get the value of id
     */ 
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set the value of id
     *
     * @return  self
     */ 
    public function setId($id)
    {
        $this->id = $id;

        return $this;
    }

    /**
     * Get the value of date
     */ 
    public function getDate()
    {
        return $this->date;
    }

    /**
     * Set the value of date
     *
     * @return  self
     */ 
    public function setDate($date)
    {
        $this->date = $date;

        return $this;
    }

    /**
     * Get the value of intensité
     */ 
    public function getIntensité()
    {
        return $this->intensité;
    }

    /**
     * Set the value of intensité
     *
     * @return  self
     */ 
    public function setIntensité($intensité)
    {
        $this->intensité = $intensité;

        return $this;
    }

    /**
     * Get the value of fadeIn
     */ 
    public function getFadeIn()
    {
        return $this->fadeIn;
    }

    /**
     * Set the value of fadeIn
     *
     * @return  self
     */ 
    public function setFadeIn($fadeIn)
    {
        $this->fadeIn = $fadeIn;

        return $this;
    }

    /**
     * Get the value of fadeOut
     */ 
    public function getFadeOut()
    {
        return $this->fadeOut;
    }

    /**
     * Set the value of fadeOut
     *
     * @return  self
     */ 
    public function setFadeOut($fadeOut)
    {
        $this->fadeOut = $fadeOut;

        return $this;
    }

    /**
     * Get the value of durée
     */ 
    public function getDurée()
    {
        return $this->durée;
    }

    /**
     * Set the value of durée
     *
     * @return  self
     */ 
    public function setDurée($durée)
    {
        $this->durée = $durée;

        return $this;
    }

    /**
     * Get the value of nom
     */ 
    public function getNom()
    {
        return $this->nom;
    }

    /**
     * Set the value of nom
     *
     * @return  self
     */ 
    public function setNom($nom)
    {
        $this->nom = $nom;

        return $this;
    }
}
?>