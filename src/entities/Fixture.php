<?php
namespace entities;

class Fixture extends Contener
{
    private string $manufacturer;
    private string $reference;
    private ?int $address;

    public function __construct(
        int $id,
        string $name,
        string $manufacturer,
        string $reference,
        ?int $address,
        array $elements = []
    )
    {
        parent::__construct($id, $name, $elements);
        $this->setManufacturer($manufacturer);
        $this->setReference($reference);
        $this->setAddress($address);
    }

    public function setElements(array $elements): void
    {
        foreach ($elements as $element) {
            if ($element instanceof Mode) {
                $this->elements[] = $element;
            }
        }
    }

    public function getManufacturer(): string
    {
        return $this->manufacturer;
    }

    public function setManufacturer(string $manufacturer): void
    {
        $this->manufacturer = $manufacturer;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }

    public function getAddress(): ?int
    {
        return $this->address;
    }

    public function setAddress(?int $address): void
    {
        $this->address = $address;
    }

}
