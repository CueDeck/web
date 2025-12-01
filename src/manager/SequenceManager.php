<?php
namespace manager;

use config\Connection;
use gateways\SequenceGateway;
use factory\IFactory;
use factory\SequenceFactory;

class SequenceManager {
    private SequenceGateway $gateway;
    private IFactory $factory;

    public function __construct()
    {  
        global $dsn, $user, $passwd;

        $this->gateway = new SequenceGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new SequenceFactory();
    }

    public function getPaginated(int $offset, int $limit) : array {
        $result = $this->gateway->getPaginated($_SESSION['id'], $offset, $limit);
        $sequences = [];
        foreach($result as $row){
            $sequences[] = $this->factory->create($row);
        }
        return $sequences;
    }

    public function postSequence(array $sequence) : bool{
        if ($this->gateway->post($sequence)){
            $sequenceId = (int) $this->gateway->getLastInsertedId();
            return $this->gateway->addToUser($_SESSION['id'], $sequenceId);
        }
        return false;
    }

    public function deleteSequence(int $id): bool{
        return $this->gateway->delete($id);
    }

    public function putSequence(int $id, array $sequence): bool{
        return $this->gateway->put($id, $sequence);
    }
}