<?php

namespace entities;

/**
 * @author Grégoire FORTUNÉ
 */
class Channel {

    private int $id;
    private int $numChannel;
    private string $type;
    private bool $isTechnical;
    
    /**
     * @param $id
     * @param $numChannel
     * @param $type
     * @param $isTechnical
     */
    public function __construct($id, $numChannel, $type, $isTechnical) {
        $this->id = $id;
        $this->numChannel = $numChannel;
        $this->type = $type;
        $this->isTechnical = $isTechnical;
    }

    /**
     * @return mixed
     */
    public function getId() { return $this->id;}

    /**
     * @return mixed
     */
    public function getNumChannel() { return $this->numChannel;}

    /**
     * @return mixed
     */
    public function getType() { return $this->type;}

    /**
     * @return mixed
     */
    public function getIsTechnical() { return $this->isTechnical;}

    /**
     * @param mixed $id
     */
    public function setId($id) { $this->id = $id;}

    /**
     * @param mixed $numChannel
     */
    public function setNumChannel($numChannel) { $this->numChannel = $numChannel;}

    /**
     * @param mixed $type
     */
    public function setType($type) { $this->type = $type;}

    /**
     * @param mixed $isTechnical
     */
    public function setIsTechnical($isTechnical) { $this->isTechnical = $isTechnical; }



}