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
     * Retrieves all sequence records from the database.
     *
     * This method executes a SQL query to select the `id` and `nom`
     * fields from the `Sequence` table. The query results are then
     * returned as an associative array.
     *
     * @return array The list of sequences retrieved from the database, each represented as an associative array.
     */
    public function selectAllSequence() : array
    {
        $query = "SELECT id, nom FROM Sequence";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }


    /**
     * Inserts a new sequence record into the database.
     *
     * This method prepares and executes an SQL `INSERT` query to add
     * a new entry into the `Sequence` table. It uses bound parameters
     * to securely insert the sequence's name, creation date, and last
     * modification date. If an exception occurs during the process,
     * the error message is displayed.
     *
     * @param Sequence $sequence The `Sequence` object containing the data to insert into the database.
     *
     * @return void
     */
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