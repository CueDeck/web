<?php

namespace gateways;

use config\Connection;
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
     * Updates an existing channel record in the database.
     *
     * This method modifies the channel type and technical flag
     * for the specified channel identified by its ID and channel number.
     *
     * @param int    $id           The ID of the related entity (e.g., fixture or device).
     * @param int    $num          The channel number to update.
     * @param string $channelType  The new type of the channel.
     * @param bool   $isTechnical  Whether the channel is technical (true) or functional (false).
     * @return bool  True if the query was executed successfully, false otherwise.
     */
    public function updateChannel(int $id, int $num, string $channelType, bool $isTechnical): bool {
        $query = "UPDATE `Channel` SET type = :type, isTechnical = :isTechnical WHERE id = :id AND numChannel = :numChannel";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT],
            ':numChannel' => [$num, PDO::PARAM_INT],
            ':type' => [$channelType, PDO::PARAM_STR],
            ':isTechnical' => [$isTechnical, PDO::PARAM_BOOL],
        ];

        return $this->con->executeQuery($query, $parameters);
    }

    /**
     * Inserts a new channel record into the database.
     *
     * This method assumes that the input parameters have been validated beforehand.
     * It adds a new channel associated with a given entity and returns its generated ID.
     *
     * @param int    $id           The ID of the related entity (e.g., fixture or device).
     * @param int    $num          The channel number.
     * @param string $channelType  The type of the channel.
     * @param bool   $isTechnical  Whether the channel is technical (true) or functional (false).
     * @return int   The ID of the newly inserted channel.
     */
    public function insertChannel(int $id, int $num, string $channelType, bool $isTechnical): int {
        $query = "INSERT INTO `Channel`(`id`, `numChannel`, `type`, `isTechnical`) VALUES (:id, :numChannel, :type, :isTechnical)";
        $parameters = [
            ':id' => [$id, PDO::PARAM_INT],
            ':numChannel' => [$num, PDO::PARAM_INT],
            ':type' => [$channelType, PDO::PARAM_STR],
            ':isTechnical' => [$isTechnical, PDO::PARAM_BOOL],
        ];

        $this->con->executeQuery($query, $parameters);
        return $this->con->lastInsertId();
    }

    /**
     * @param int $channelId The ID of the channel to delete
     * @return bool if the delete was successfully done or not
     */
    public function deleteChannels(int $channelId): bool {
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

}