<?php

namespace entities;

class Config
{
    public function getValue(): int
    {
        return $this->value;
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
    }
    public function getCanal(): int
    {
        return $this->canal;
    }

    public function setCanal(int $canal): void
    {
        $this->canal = $canal;
    }
    public function getScene(): int
    {
        return $this->scene;
    }

    public function setScene(int $scene): void
    {
        $this->scene = $scene;
    }
    private int $scene;
    private  int $canal;
    private int $value;

    /**
     * @param int $scene
     * @param int $canal
     * @param int $value
     */
    public function __construct(int $scene, int $canal, int $value)
    {
        $this->scene = $scene;
        $this->canal = $canal;
        $this->value = $value;
    }




}