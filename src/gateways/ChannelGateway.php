<?php

namespace gateways;

use config\Connection;
use entities\Channel;
use PDO;

class ChannelGateway {

    private Connection $con;

    public function __construct(Connection $con) { $this->con = $con; }

    public function InsertChannel(Channel $channel) {
        $query = "INSERT INTO 'Channel' (id, numChannel, type, isTechnical) VALUES (:id, :numChannel, :type, :isTechnical)";
        $parameters = [
            ":id" => [$channel->getId(), PDO::PARAM_INT],
            ":numChannel" => [$channel->getNumChannel(), PDO::PARAM_INT],
            ":type"=> [$channel->getType(), PDO::PARAM_STR],
            ":isTechnical"=> [$channel->getIsTechnical(), PDO::PARAM_BOOL],
        ];

        return $this->con->executeQuery($query, $parameters);

    }

}