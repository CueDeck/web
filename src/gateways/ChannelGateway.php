<?php

namespace gateways;

use config\Connection;
use entities\Channel;
use PDO;

class ChannelGateway {

    private Connection $con;

    public function __construct(Connection $con) { $this->con = $con; }

    /**
     * @return array An array of all the channels present in the DB
     */
    public function selectAll(): array {
        $query = "SELECT * FROM `Channel`";
        $this->con->executeQuery($query);
        return $this->con->getResults();
    }

    /**
     * Check if the channel id's present in the DB prior to calling this function
     * @param int $id the channel id
     * @return array returns all the infos of a specific channel
     */
    public function selectById(int $id): array {
        $query = "SELECT * FROM `Channel` WHERE id = :id";
        $parameters = [':id' => [$id, PDO::PARAM_INT]];

        $this->con->executeQuery($query, $parameters);
        return $this->con->getResults();
    }

    /**
     * @param Channel $channel the channel we want to update
     * @return bool if the query was executed
     */
    public function updateChannel(Channel $channel, int $id, int $num): bool {
        $query = "UPDATE `Channel` SET type = :type, isTechnical = :isTechnical WHERE id = :id AND numChannel = :numChannel";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT],
            ':numChannel' => [$num, PDO::PARAM_INT],
            ':type' => [$channel->getType(), PDO::PARAM_STR],
            ':isTechnical' => [$channel->getIsTechnical(), PDO::PARAM_BOOL],
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Implies that a verification was made before calling the function
     * @param Channel $channel The channel we want to add to the DB
     * @return int The ID of the inserted channel
     */
    public function insertChannel(Channel $channel): int {
        $query = "INSERT INTO `Channel`(`id`, `numChannel`, `type`, `isTechnical`) VALUES (:id, :numChannel, :type, :isTechnical)";
        $parameters = [
            ':id' => [$channel->getId(), PDO::PARAM_INT],
            ':numChannel' => [$channel->getNumChannel(), PDO::PARAM_INT],
            ':type' => [$channel->getType(), PDO::PARAM_STR],
            ':isTechnical' => [$channel->getIsTechnical(), PDO::PARAM_BOOL],
        ];

        $this->con->executeQuery($query, $parameters);
        return $this->con->lastInsertId();
    }

    /**
     * @param int $channelId The ID of the channel to delete
     * @return bool if the delete was successfully done or not
     */
    public function deleteChannel(int $channelId): bool {
        $query = "DELETE FROM `Channel` WHERE id = :id";
        $parameters = [
            ':id' => [$channelId, PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    public function deleteChannelByNum(int $channelId, int $num): bool {
        $query = "DELETE FROM `Channel` WHERE id = :channelId AND numChannel = :num";
        $parameters = [
            ':channelId' => [$channelId, PDO::PARAM_INT],
            ':num' => [$num, PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Delete all channels belonging to a specific device
     * @param int $deviceId The ID of the device whose channels should be deleted
     * @return bool if the delete was successfully done or not
     */
    public function deleteChannelsByDeviceId(int $deviceId): bool {
        $query = "DELETE FROM `Channel` WHERE id = :deviceId";
        $parameters = [
            ':deviceId' => [$deviceId, PDO::PARAM_INT]
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Get all channels belonging to a specific device
     * @param int $deviceId The ID of the device
     * @return array returns all channels of a specific device
     */
    public function selectByDeviceId(int $deviceId): array {
        $query = "SELECT * FROM `Channel` WHERE id = :deviceId ORDER BY numChannel";
        $parameters = [':deviceId' => [$deviceId, PDO::PARAM_INT]];

        $this->con->executeQuery($query, $parameters);
        return $this->con->getResults();
    }

}