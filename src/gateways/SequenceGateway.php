<?php
namespace gateways;

use config\Connection;
use PDO;

class SequenceGateway {
    private Connection $co;
    public function __construct(Connection $co){
        parent::__construct($co);
    }

    public function getPaginated(int $offset, int $limit): array{
        $query = "SELECT * FROM Sequence s
        JOIN User_sequence us on us.user_d = :userId
        LIMIT :limit OFFSET :offset ";
        $this->co->executeQuery($query, array(
            ':offset' => array($offset, PDO::PARAM_INT),
            ':limit' => array($limit, PDO::PARAM_INT),
            ':userId' => [$_SESSION['id'], PDO::PARAM_INT]
        ));
        return $this->co->getResults();

    }

    public function post(array $sequence): bool{
        
    }

    public function addToUser(int $idUser, int $idSequence){
        
    }



    public function put(int $id, array $sequence){

    }

    public function delete(int $id){

    }
}