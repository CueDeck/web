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
        $query = "SELECT id, nom FROM Sequence";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    public function addSequence($sequence){
        try {
            $query = "INSERT INTO Sequence (id, nom, dateCreation, dateLastModif) VALUES (NULL, :nom, :dateCreation, :dateLastModif)";
            $this->con->executeQuery($query, array(
                ':nom' => array($sequence->getName(), PDO::PARAM_STR),
                ':dateCreation' => array($sequence->getDateCreation(), PDO::PARAM_STR),
                ':dateLastModif' => array($sequence->getDateLastModif(), PDO::PARAM_STR)
            ));
        }
        catch (\Exception  $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }
}

?>