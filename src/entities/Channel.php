<?php

namespace entities;

/**
 * Channel entity representing a lighting or control channel for a device
 * 
 * This class manages individual channels that can be of different types (R, G, B, etc.) and can be marked as technical or standard channels.
 * 
 * @author Grégoire FORTUNÉ
 */
class Channel {

    /** @var string Red color channel type */
    const TYPE_R = 'R';
    /** @var string Green color channel type */
    const TYPE_G = 'G';
    /** @var string Blue color channel type */
    const TYPE_B = 'B';
    
    /** @var array List of valid channel types */
    const VALID_TYPES = [
        self::TYPE_R,
        self::TYPE_G,
        self::TYPE_B,
    ];

    /** @var int Device ID that owns this channel */
    private int $id;
    
    /** @var int Channel number (1-32) */
    private int $numChannel;

    /** @var string Channel type (R, G, B, clignotement, etc.) */
    private string $type;

    /** @var bool Whether this is a technical channel or standard channel */
    private bool $isTechnical;
    
    /**
     * Channel constructor
     * 
     * @param int $id Device ID that owns this channel
     * @param int $numChannel Channel number (1-32)
     * @param string $type Channel type (R, G, B, etc.)
     * @param bool $isTechnical True if this is a technical channel, false for standard
     */
    public function __construct($id, $numChannel, $type, $isTechnical) {
        $this->id = $id;
        $this->numChannel = $numChannel;
        $this->type = $type;
        $this->isTechnical = $isTechnical;
    }

    /**
     * Get the device ID that owns this channel
     * 
     * @return int Device ID
     */
    public function getId() { return $this->id;}

    /**
     * Get the channel number
     * 
     * @return int Channel number (1-32)
     */
    public function getNumChannel() { return $this->numChannel;}

    /**
     * Get the channel type
     * 
     * @return string Channel type (R, G, B, clignotement, puissance_lumineuse, etc.)
     */
    public function getType() { return $this->type;}

    /**
     * Check if this is a technical channel
     * 
     * @return bool True if technical channel, false if standard channel
     */
    public function getIsTechnical() { return $this->isTechnical;}

    /**
     * Set the device ID for this channel
     * 
     * @param int $id Device ID
     * @return void
     */
    public function setId($id) { $this->id = $id;}

    /**
     * Set the channel number
     * 
     * @param int $numChannel Channel number (1-32)
     * @return void
     */
    public function setNumChannel($numChannel) { $this->numChannel = $numChannel;}

    /**
     * Set the channel type
     * 
     * @param string $type Channel type (R, G, B, clignotement, puissance_lumineuse, etc.)
     * @return void
     */
    public function setType($type) { $this->type = $type;}

    /**
     * Set whether this is a technical channel
     * 
     * @param bool $isTechnical True for technical channel, false for standard channel
     * @return void
     */
    public function setIsTechnical($isTechnical) { $this->isTechnical = $isTechnical; }

}