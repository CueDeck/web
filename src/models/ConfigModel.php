<?php

namespace models;

use entities\Config;
use gateways\ConfigGateway;
use config\Connection;


class ConfigModel
{
    private $gateway;

    public function __construct()
    {
        global $dsn, $user, $passwd;
        $this->gateway = new ConfigGateway(new Connection($dsn, $user, $passwd));
    }

    public function getAllConfig(): array
    {
        $result = $this->gateway->selectAll();
        $config = [];
        foreach ($result as $val)
        {
            $config[] = new Config(
                $val['scene'],
                $val['canal'],
                $val['value'],
            );
        }
        return $config;
    }

    public function addConf(Config $conf): bool{
        return $this->gateway->insertConfig($conf);
    }

    public function deleteConf(int $scene): bool{
        return $this->gateway->deleteConfig($scene);
    }

    public function getConfById(int $id) : array
    {
        $result = $this->gateway->selectConfById($id);
        $config = [];
        foreach ($result as $val)
        {
            $config[] = new Config(
                $val['scene'],
                $val['canal'],
                $val['value'],
            );
        }
        return $config;
    }

    public function upDateConf(Config $conf){
        return $this->gateway->upDateConf($conf);
    }

}