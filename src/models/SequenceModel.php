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
     * @return array An array of sequence
     * 
     * convert the array of sequence from the gateway into an array of Sequence entity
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

    public function addSequence($name){
        $sequence = new Sequence(0, $name, date('Y-m-d'), date('Y-m-d'));
        var_dump($sequence);
        $this->gateway->addSequence($sequence);
    }
}

?>