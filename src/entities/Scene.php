<?php
namespace entities;

class Scene extends Contener 
{
    private int $time;
    private int $fadeIn;
    private int $fadeOut;
    private int $intensity;
    private string $date;

    public function __construct(array $scene)
    {
        parent::__construct($scene['id'], $scene['name'], $scene['elements']);
        $this->setTime($scene['time']);
        $this->setFadeIn($scene['fadeIn']);
        $this->setFadeOut($scene['fadeOut']);
        $this->setIntensity($scene['intensity']);
        $this->setDate($scene['date']);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) 
        {
            if ($element instanceof Fixture)
            {
                $this->elements[] = $element;
            }
        }
    }

    public function getTime(): int 
    {
        return $this->time;
    }

    public function setTime(int $time): void 
    {
        $this->time = $time;
    }

    public function getFadeIn(): int 
    {
        return $this->fadeIn;
    }

    public function setFadeIn(int $fadeIn): void 
    {
        $this->fadeIn = $fadeIn;
    }

    public function getFadeOut(): int 
    {
        return $this->fadeOut;
    }

    public function setFadeOut(int $fadeOut): void 
    {
        $this->fadeOut = $fadeOut;
    }

    public function getIntensity(): int 
    {
        return $this->intensity;
    }

    public function setIntensity(int $intensity): void 
    {
        $this->intensity = $intensity;
    }

    public function getDate(): string 
    {
        return $this->date;
    }

    public function setDate(string $date): void 
    {
        $this->date = $date;
    }
}