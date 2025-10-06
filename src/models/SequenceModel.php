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

    public function getAllSequence(): array
    {
        $result = $this->gateway->selectAllSequence();
        $sequences = [];
        foreach ($result as $value)
        {
            $sequences[] = new Sequence(
                $value['id'],
                $value['name'],
                $value['date']
            );
        }
        return $sequences;
    }
}

?>