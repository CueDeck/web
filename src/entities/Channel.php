<?php

namespace entities;

/**
 * @author Grégoire FORTUNÉ
 */
class Channel {

    ### Constantes pour les types de channels (éclairage et contrôles)
    const TYPE_R = 'R';
    const TYPE_G = 'G';
    const TYPE_B = 'B';
    const TYPE_CLIGNOTEMENT = 'clignotement';
    const TYPE_PUISSANCE_LUMINEUSE = 'puissance_lumineuse';
    const TYPE_MOTEUR_TOURNANT = 'moteur_tournant';
    const TYPE_MONTANT = 'montant';
    const TYPE_DESCENDANT = 'descendant';
    
    const VALID_TYPES = [
        self::TYPE_R,
        self::TYPE_G,
        self::TYPE_B,
        self::TYPE_CLIGNOTEMENT,
        self::TYPE_PUISSANCE_LUMINEUSE,
        self::TYPE_MOTEUR_TOURNANT,
        self::TYPE_MONTANT,
        self::TYPE_DESCENDANT
    ];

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