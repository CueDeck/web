<?php

namespace gateways;

use config\Connection;
use entities\Device;
use PDO;

/**
 * @author Gabriel Chataigner
 */
class SequenceGateway
{
    private Connection $con;

    public function __construct(Connection $con) {
        $this->con = $con;
    }

    /**
     * @return array An array of sequence present in the DB
     */
    public function selectAllSequence() : array
    {
        $query = "SELECT * FROM `Sequence`";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }
}

?>