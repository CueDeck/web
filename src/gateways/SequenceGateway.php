<?php

namespace gateways;

use config\Connection;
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
     * a new entry to the `Sequence` table. It securely binds parameters
     * for the sequence's name, creation date, and last modification date.
     * If an exception occurs during execution, the error message is displayed.
     *
     * @param string $name          The name of the sequence to insert.
     * @param string $dateCreation  The creation date of the sequence (format: Y-m-d).
     * @param string $dateLastModif The last modification date of the sequence (format: Y-m-d).
     *
     * @return void
     */
    public function addSequence(string $name, string $dateCreation, string $dateLastModif): void{
        try {
            $query = "INSERT INTO Sequence (id, nom, dateCreation, dateLastModif) VALUES (NULL, :nom, :dateCreation, :dateLastModif)";
            $this->con->executeQuery($query, array(
                ':nom' => array($name, PDO::PARAM_STR),
                ':dateCreation' => array($dateCreation, PDO::PARAM_STR),
                ':dateLastModif' => array($dateLastModif, PDO::PARAM_STR)
            ));
        }
        catch (\Exception  $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }
}

?>