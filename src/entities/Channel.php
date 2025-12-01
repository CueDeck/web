<?php
namespace entities;

class Channel {
    private int $idFixture;
    private int $numChannel;
    private int $value;
    private ChannelType $type;
    private bool $isTechnical;

    public function __construct(int $idFixture, int $numChannel, int $value, ChannelType $type, bool $isTechnical){
        $this->idFixture = $idFixture;
        $this->numChannel = $$numChannel;
        $this->value = $value;
        $this->type = $type;
        $this->isTechnical = $isTechnical;
    }
}