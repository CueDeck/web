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

    public function addConf(int $scene, int $canal, int $value): bool{
        $conf = new Config($scene, $canal, $value);
        return $this->gateway->insertConfig($conf);
    }

    public function deleteConf(int $scene, int $canal): bool{
        return $this->gateway->deleteConfig($scene, $canal);
    }

    public function getConfByIdAndPage(int $id, int $limitConf, int $offset) : array
    {
        $result = $this->gateway->selectConfByIdAndPage($id, $limitConf, $offset);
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

    public function upDateConf(int $scene, int $canal, int $value) : bool{
        return $this->gateway->upDateConf($conf);
    }

    public function getNbConf(int $idScene) : int{
        return $this->gateway->getConfCount($idScene);
    }

}