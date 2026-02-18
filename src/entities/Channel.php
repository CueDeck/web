<?php
namespace entities;

class Channel extends Element
{
    private int $numChannel;
    private int $value;
    private ChannelType $type;
    private bool $isTechnical;

    public function __construct(int $id, int $numChannel, int $value, ChannelType $type, bool $isTechnical)
    {
        $this->id = $id;
        $this->numChannel = $numChannel;
        $this->value = $value;
        $this->type = $type;
        $this->isTechnical = $isTechnical;
    }

    public function getNumChannel(): int
    {
        return $this->numChannel;
    }

    public function setNumChannel(int $numChannel): void
    {
        $this->numChannel = $numChannel;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
    }

    public function getType(): string
    {
        return $this->type->value;
    }

    public function setType(ChannelType $type): void
    {
        $this->type = $type;
    }

    public function isTechnical(): bool
    {
        return $this->isTechnical;
    }

    public function setIsTechnical(bool $isTechnical): void
    {
        $this->isTechnical = $isTechnical;
    }
}
