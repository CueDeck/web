<?php

use PHPUnit\Framework\TestCase;
use factories\ModeFactory;
use entities\Mode;

class ModeFactoryTest extends TestCase
{
    private ModeFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new ModeFactory();
    }

    public function test_create_returns_mode_instance_with_correct_data(): void
    {
        $data = [
            'id' => 42,
            'name' => 'Standard Mode',
            'Channels' => ['Email']
        ];

        $result = $this->factory->create($data);

        $this->assertInstanceOf(Mode::class, $result);

        // On utilise une petite fonction utilitaire pour lire les propriétés protégées
        $this->assertEquals(42, $this->getProtectedProperty($result, 'id'));
        $this->assertEquals('Standard Mode', $this->getProtectedProperty($result, 'name'));
    }

    /**
     * Méthode utilitaire pour accéder aux membres protected/private
     */
    private function getProtectedProperty($object, $propertyName)
    {
        $reflection = new ReflectionProperty(get_class($object), $propertyName);
        $reflection->setAccessible(true); // On force l'accès
        return $reflection->getValue($object);
    }
}