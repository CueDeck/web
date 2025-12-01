<?php
namespace manager;

use config\Connection;
use factory\FixtureFactory;
use factory\IFactory;
use gateways\FixtureGateway;

class FixtureManager
{
    private FixtureGateway $gateway;
    private IFactory $factory;

    /**
     *
     */
    public function __construct()
    {
        global $dsn, $user, $passwd;
        $this->gateway = new FixtureGateway(new Connection($dsn, $user, $passwd));
        $this->factory = new FixtureFactory();
    }

    /**
     * @param int $offset
     * @param int $limit
     * @return array
     */
    public function getPaginated(int $offset, int $limit) : array {
        $result = $this->gateway->getPaginated($_SESSION['id'], $offset, $limit);
        $fixtures = [];
        foreach ($result as $row) {
            $fixtures[] = $this->factory->create($row);
        }
        return $fixtures;
    }

    /**
     * @param array $fixture
     * @return bool
     */
    public function postFixture(array $fixture) : bool {
        if($this->gateway->post($fixture)){
            $fixtureId = (int) $this->gateway->getLastInsertedId();
            return $this->gateway->addToUser($_SESSION['id'], $fixtureId);
        }
        return false;
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteFixture(int $id) : bool {
        return $this->gateway->delete($id);
    }

    /**
     * @param int $id
     * @param array $fixture
     * @return bool
     */
    public function putFixture(int $id, array $fixture) : bool {
        return $this->gateway->put($id, $fixture);
    }
}