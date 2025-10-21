<?php

namespace models;

use entities\Device;
use entities\Sequence;
use gateways\DeviceGateway;
use config\Connection;
use gateways\SequenceGateway;

/**
 * @author Gabriel Chataigner
 */
class SequenceModel
{
    private $gateway;

        public function __construct() { 
        global $dsn, $user, $passwd; 
        $this->gateway = new SequenceGateway(new Connection($dsn,$user,$passwd)); 
    }

    /**
     * Retrieves all sequences from the database.
     *
     * This method calls the gateway to fetch all sequence records and
     * converts each database entry into a `Sequence` object. The date fields
     * are currently left empty but can be filled later if needed.
     *
     * @return array An array of `Sequence` objects representing all sequences in the database.
     */
    public function getAllSequence(): array
    {
        $result = $this->gateway->selectAllSequence();
        $sequences = [];
        foreach ($result as $value)
        {
            $sequences[] = new Sequence(
                $value['id'],
                $value['nom'],
                "",
                ""
                // $value['dateCreation'],
                // $value['dateLastModif']

            );
        }
        return $sequences;
    }

    /**
     * Adds a new sequence to the database.
     *
     * This method creates a new `Sequence` object with the given name
     * and automatically assigns the current date as both the creation
     * and update date. It then calls the gateway to insert the sequence
     * into the database.
     *
     * @param string $name The name of the sequence to add.
     *
     * @return void
     */
    public function addSequence($name){
        $sequence = new Sequence(0, $name, date('Y-m-d'), date('Y-m-d'));
        $this->gateway->addSequence($sequence);
    }
}

?>