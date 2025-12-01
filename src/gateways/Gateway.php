<?php
namespace gateways;

use config\Connection;

abstract class Gateway{
    private Connection $co;

    public function __construct(Connection $co){
        $this->co= $co;
    }

    public function getLastInsertedId(): string|bool {
        return $this->co->lastInsertId();
    }

}