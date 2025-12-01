<?php
namespace entities;

class Channel {
    private int $idDevice;
    private int $numChannel;
    private int $value;
    private ChannelType $type;
    private bool $isTechnical;

    public function __construct(int $idDevice, int $numChannel, int $value, ChannelType $type, bool $isTechnical){
        $this->idDevice = $idDevice;
        $this->numChannel = $$numChannel;
        $this->value = $value;
        $this->type = $type;
        $this->isTechnical = $isTechnical;
    }
}