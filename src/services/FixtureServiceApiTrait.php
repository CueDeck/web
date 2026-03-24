<?php
namespace services;

use factories\FixtureFactory;
use factories\ChannelFactory;

trait FixtureServiceApiTrait
{

    public function getFixturePaginated(int $offset, int $limit): array
    {
        $response = $this->getUrl(
            $this->apiUrl . "fixture?id=" . $_SESSION['id'] . "&index=$offset&count=$limit"
        );
        if ($response === false || $this->lastHttpCode === 404) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $items = $data['items'];
            $fixtures = array_map(function($item) use ($factory) {
                return $factory->create($item);
            }, $items);
        } else {
            $fixtures = [];
        }
        return $fixtures;
    }

    public function getFixtureById(int $idFixture): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture");
        if ($response === false || $this->lastHttpCode === 404) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            $fixtures =  $factory->create($data);
            $modesData = [];
            if (isset($data['elements'])) {
                foreach ($data['elements'] as $mode) {
                    if (isset($mode['$type']) && $mode['$type'] === 'mode') {

                        $channels = [];
                        if (isset($mode['elements']) && is_array($mode['elements'])) {
                            foreach ($mode['elements'] as $channel) {
                                if (isset($channel['$type']) && $channel['$type'] === 'channel') {
                                    $channel['type'] = $channel['channelType'];
                                    $channel['IsTechnical'] = $channel['isTechnical'] ? 1:0;
                                    $channels[] = $channel;
                                }
                            }
                        }

                        // Order channels by their numChannel
                        usort($channels, function($a, $b) {
                            $na = $a['numChannel'];
                            $nb = $b['numChannel'];
                            return $na <=> $nb;
                        });

                        $modesData[] = [
                            'id' => $mode['id'] ?? null,
                            'name' => $mode['name'] ?? '',
                            'channelCount' => count($channels),
                            'channel' => $channels
                        ];
                    }
                }
            }
        } else {
            $fixtures = [];
            $modesData = [];
        }
        return ['fixture' => $fixtures, 'modes' => $modesData];
    }

    public function getAllModesByFixture(int $idFixture): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture/modes");
        if ($response === false) {
            return [];
        }
        $data = json_decode($response, true);
        if (!empty($data)) {
            return $data;
        }
        return [];
    }

    public function getCountFixtures(): int
    {
        $response = $this->getUrl($this->apiUrl . "fixture/count");
        if ($response === false) {
            return 0;
        }
        return $response;
    }

    public function getFixturesBySpectacle(int $idSpectacle): array
    {
        $reponse = $this->getUrl($this->apiUrl . "fixture/spectacle/$idSpectacle");
        if ($reponse === false) {
            return [];
        }
        $factory = new FixtureFactory();
        $data = json_decode($reponse, true);

        if (!empty($data)) {
            $fixtures = [];
            foreach ($data as $fixture) {
                $fixtures[] = [
                    $factory->create($fixture),
                    'mode' => $fixture['elements'][0]['name']
                ];
            }

            // Sort fixtures by stored address (ascending)
            usort($fixtures, function($a, $b) {
                $addrA = $a[0]->getAddress();
                $addrB = $b[0]->getAddress();
                return $addrA <=> $addrB;
            });
        } else {
            $fixtures = [];
        }
        return $fixtures;
    }



    public function getFixtureNotInScene(int $idScene, int $idSpectacle): array
    {
        $reponse = $this->getUrl($this->apiUrl . "fixture/unused?spectacleId=$idSpectacle&sceneId=$idScene");
        if ($reponse === false) {
            return [];
        }
        $fixtures = [];
        $factory = new FixtureFactory();
        $data = json_decode($reponse, true);
        if (!empty($data)) {
            foreach($data as $fixture) {
                $fixtures[] = [
                    $factory->create($fixture),
                    'mode' => [
                        'id' => $fixture['elements'][0]['id'],
                        'name' => $fixture['elements'][0]['name']
                    ]
                ];
            }
        }
        return $fixtures;
    }

    public function getFixtureInScene(int $idScene): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/scene/$idScene");
        
        if ($response === false) {
            return [];
        }
        $fixtures = [];

        $factory = new FixtureFactory();
        $data = json_decode($response, true);
        if (!empty($data)) {
            foreach($data as $fixture) {
                $fixtures[] = [
                    $factory->create($fixture),
                    'mode' => [
                        'id' => $fixture['elements'][0]['id'],
                        'name' => $fixture['elements'][0]['name']
                    ]
                ];
            }
        }
        return $fixtures;
    }

    public function postFixture(array $fixtureData): string|bool
    {

        $fixtureBody = $this->constrFixtureBody($fixtureData);

        $response = $this->postUrl($this->apiUrl . "fixture?userId=$_SESSION[id]", $fixtureBody);

        if ($response == false || $this->lastHttpCode >= 400) {
            return false;
        }

        $data = json_decode($response, true);
        return $data['id'] ?? false;
    }

    public function putFixture(int $idFixture, array $fixtureData): void
    {
        $fixtureBody = $this->constrFixtureBody($fixtureData);

        $this->putUrl($this->apiUrl . "fixture/$idFixture", $fixtureBody);

    }

    private function constrFixtureBody(array $fixtureData)
    {
        $fixtureBody = [
            "id" => 0,
            '$type' => "fixture",
            "name" => $fixtureData["name"],
            "elements" => [],
            "manufacturer" => $fixtureData["manufacturer"],
            "reference" => $fixtureData["reference"],
            "address" => 0
        ];

        foreach ($fixtureData["modes"] as $mode) {
            $mode_ = [
                '$type' => 'mode', // EN PREMIER
                'id' => isset($mode['id']) ? (int)$mode['id'] : 0,
                'name' => $mode['name'],
                "fixture" => [],
                'elements' => []
            ];

            foreach ($mode['channels'] as $index => $channel) {
                // Normalize legacy key casing and convert to bool
                $rawIsTechnical = $channel['isTechnical'] ?? $channel['IsTechnical'] ?? false;
                $isTechnical = filter_var($rawIsTechnical, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                $mode_['elements'][] = [
                    '$type' => 'channel', // EN PREMIER
                    'id' => isset($channel['id']) ? (int)$channel['id'] : 0,
                    'value' => $index,
                    'channelType' => $channel['type'] ?? 'DIMMER',
                    'isTechnical' => $isTechnical === null ? false : $isTechnical
                ];
            }
            $fixtureBody['elements'][] = $mode_;
        }
        return $fixtureBody;
    }

    public function deleteFixture(int $idFixture): void
    {
        $this->deleteUrl($this->apiUrl . "fixture/$idFixture");
    }

    /**
     * Import a QLC+ fixture definition (.qxf/.xml) and create the corresponding fixture
     * in the remote API. Files are expected to be complete (no external lookup).
     *
     * @return array{success:bool,createdId:string|bool|null,fixture:array|null,errors:array<int,string>}
     */
    public function importFixtureFromQlcFile(string $filePath): array
    {
        $errors = [];

        if (!is_readable($filePath)) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['File not readable or missing.'],
            ];
        }

        $xmlContent = file_get_contents($filePath);
        if ($xmlContent === false) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['Unable to read uploaded file.'],
            ];
        }

        $parsed = $this->parseQlcFixtureXml($xmlContent);
        if ($parsed === null) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => null,
                'errors' => ['The file is not a valid QLC+ XML.'],
            ];
        }

        if (empty($parsed['fixture']['modes'])) {
            return [
                'success' => false,
                'createdId' => null,
                'fixture' => $parsed['fixture'],
                'errors' => ['No usable mode found in the QLC+ definition.'],
            ];
        }

        $createdId = $this->postFixture($parsed['fixture']);
        if ($createdId === false) {
            $errors[] = "Fixture creation failed on remote API.";
        }

        return [
            'success' => $createdId !== false,
            'createdId' => $createdId,
            'fixture' => $parsed['fixture'],
            'errors' => $errors,
        ];
    }

    public function getFixtureSpectacleConfig(int $idSpectacleFixture): array
    {
        $response = $this->getValuesConfigSpectacleFixture($idSpectacleFixture);
        $channels = [];
        $factory = new ChannelFactory();
        foreach ($response as $channel) {
            $channels[] = $factory->create([
                'id' => $channel['channelId'],
                'address' => $channel['address'],
                'numChannel' => $channel['numChannel'],
                'isTechnical' => $channel['isTechnical'],
                'type' => $channel['channelType'],
                'value' => $channel['value']
            ]);
        }


        return $channels;
    }

    public function putFixtureConfig(int $idSpectacleFixture, array $configs): void
    {
        $content = [];
        foreach ($configs as $key => $config) {
            $content[] = [
                "channelId" => (int)$key,
                "value" => (int)$config
            ];
        }
        $this->putUrl($this->apiUrl . "fixture/$idSpectacleFixture/configurations", $content);
    }

    public function getValuesConfigSpectacleFixture(int $idFixture): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/$idFixture/configurations");
        if ($response === false) {
            return [];
        }
        $data = json_decode($response, true);

        if (!empty($data)) {
            return $data;
        }
        return [];
    }

    /**
     * Get available channel types from the API.
     * Returns array of strings (type values).
     */
    public function getChannelTypes(): array
    {
        $response = $this->getUrl($this->apiUrl . "fixture/channels/types");
        if ($response === false) {
            return [];
        }
        $data = json_decode($response, true);
        if (is_array($data) && !empty($data)) {
            return $data;
        }
        return [];
    }

    /**
     * Cached map of available channel types (uppercased => original).
     * Avoids repeated fetching when API contains many types.
     * @var array<string,string>|null
     */
    private static $cachedChannelTypes = null;

    /**
     * Return a map of available channel types, cached in-memory.
     * If the cache is empty it will call `getChannelTypes()` once.
     *
     * @return array<string,string> map uppercased => original
     */
    private function getCachedChannelTypes(): array
    {
        if (self::$cachedChannelTypes !== null) {
            return self::$cachedChannelTypes;
        }
        $list = [];
        try {
            $types = $this->getChannelTypes();
            foreach ($types as $t) {
                $key = $this->normalizeTypeKey((string)$t);
                $list[$key] = $t;
            }
        } catch (\Throwable $e) {
            $list = [];
        }
        self::$cachedChannelTypes = $list;
        return $list;
    }

    /**
     * Normalize a candidate string to the form used in the cached keys.
     */
    private function normalizeTypeKey(string $s): string
    {
        $u = strtoupper($s);
        // replace non-alphanumeric by underscores and collapse multiples
        $u = preg_replace('/[^A-Z0-9]+/', '_', $u);
        $u = trim($u, '_');
        return $u === '' ? $s : $u;
    }

        /**
     * Parse a QLC+ fixture XML into the format expected by postFixture().
     *
     * @param string      $xmlContent        Raw XML content.
     * @param string|null $manufacturerHint  Manufacturer to use if missing in XML.
     * @param string|null $modelHint         Model to use if missing in XML.
     *
     * @return array|null
     */
    private function parseQlcFixtureXml(string $xmlContent, ?string $manufacturerHint = null, ?string $modelHint = null): ?array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent);
        if ($xml === false) {
            return null;
        }

        $manufacturer = trim((string)($xml->Manufacturer ?? $manufacturerHint ?? ''));
        $model = trim((string)($xml->Model ?? $modelHint ?? ''));

        // Build channel definitions map from the <Channel> section.
        $channelDefinitions = [];
        if (isset($xml->Channel)) {
            foreach ($xml->Channel as $channelNode) {
                $name = trim((string)$channelNode['Name']);
                if ($name === '') {
                    continue;
                }

                $group = strtoupper(trim((string)$channelNode->Group));

                // collect Capability texts (if any) to help detect technical channels
                $capabilities = [];
                if (isset($channelNode->Capability)) {
                    foreach ($channelNode->Capability as $cap) {
                        $capabilities[] = trim((string)$cap);
                    }
                }

                $channelDefinitions[$name] = [
                    'group' => $group,
                    'name' => $name,
                    'type' => $this->mapQlcChannelType($group, $name),
                    'isTechnical' => $this->isTechnicalChannel($group, $name, $capabilities),
                ];
            }
        }

        $modes = [];
        $modeIndex = 1;

        if (isset($xml->Mode)) {
            foreach ($xml->Mode as $modeNode) {
                $modeName = trim((string)$modeNode['Name']);
                if ($modeName === '') {
                    $modeName = 'Mode ' . $modeIndex;
                }

                $channelsForMode = [];
                $ordered = [];
                foreach ($modeNode->Channel as $channelRef) {
                    $refName = trim((string)$channelRef);
                    $order = isset($channelRef['Number']) ? (int)$channelRef['Number'] : count($ordered);

                    if (!isset($channelDefinitions[$refName])) {
                        continue;
                    }

                    $ordered[] = [
                        'order' => $order,
                        'channel' => [
                            'type' => $channelDefinitions[$refName]['type'],
                            'isTechnical' => $channelDefinitions[$refName]['isTechnical'],
                        ],
                    ];
                }

                usort($ordered, function(array $a, array $b) {
                    return $a['order'] <=> $b['order'];
                });

                foreach ($ordered as $item) {
                    $channelsForMode[] = $item['channel'];
                }

                if (!empty($channelsForMode)) {
                    $modes[] = [
                        'name' => $modeName,
                        'channels' => $channelsForMode,
                    ];
                }
                $modeIndex++;
            }
        }

        $fallbackName = $model !== '' ? $model : ($manufacturer !== '' ? $manufacturer . ' fixture' : 'QLC Fixture');
        $reference = $model !== '' ? $model : ($manufacturer !== '' ? $manufacturer : 'QLC');

        return [
            'fixture' => [
                'name' => $fallbackName,
                'manufacturer' => $manufacturer !== '' ? $manufacturer : 'Unknown',
                'reference' => $reference,
                'modes' => $modes,
            ],
            'manufacturer' => $manufacturer,
            'model' => $model,
        ];
    }

    /**
     * Try to download an official fixture definition from the QLC+ GitHub library.
     */

    /**
     * Map a QLC+ channel group/name to the closest ChannelType.
     */
    private function mapQlcChannelType(string $group, string $name): string
    {
        $groupUpper = strtoupper($group);
        $nameUpper = strtoupper($name);

        // Candidate: prefer normalized name, else normalized group
        $candidateRaw = $nameUpper !== '' ? $nameUpper : $groupUpper;
        $candidate = $this->normalizeTypeKey($candidateRaw);

        if ($candidate === '' || $candidate === null) {
            return 'GENERIC';
        }

        $availableMap = $this->getCachedChannelTypes();

        $matches = [];
        foreach ($availableMap as $upper => $orig) {
            if (str_contains($upper, $candidate)) {
                $matches[$upper] = $orig;
            }
        }

        if (empty($matches)) {
            return 'GENERIC';
        }

        // choose the shortest matching API key (most specific)
        uksort($matches, function($a, $b) {
            return strlen($a) <=> strlen($b);
        });
        $firstKey = array_key_first($matches);
        return $matches[$firstKey];
    }

    /**
     * Flag channels that are likely technical (control/maintenance) rather than scenic.
     */
    /**
     * Determine whether a QLC+ channel should be considered "technical".
     * Uses group, name and optional capability texts for a more reliable decision.
     *
     * @param string $group
     * @param string $name
     * @param array<int,string> $capabilities
     */
    private function isTechnicalChannel(string $group, string $name, array $capabilities = []): bool
    {
        $groupUpper = strtoupper($group);
        $nameUpper = strtoupper($name);

        // Explicit technical group hints (must be precise)
        $technicalGroupHints = ['CONTROL', 'MAINTENANCE', 'SERVICE'];
        foreach ($technicalGroupHints as $hint) {
            if (str_contains($groupUpper, $hint)) {
                return true;
            }
        }

        // Name-based tokens that strongly indicate technical channels
        $technicalNameTokens = ['RESET', 'TEST', 'DIAGNOSTIC', 'SERVICE', 'MAINTENANCE', 'FACTORY', 'TAMPER'];
        foreach ($technicalNameTokens as $tok) {
            if (str_contains($nameUpper, $tok)) {
                return true;
            }
        }

        // Check capability descriptions for 'no function', 'not used', 'unused' etc.
        foreach ($capabilities as $cap) {
            $capU = strtoupper($cap);
            if (str_contains($capU, 'NO FUNCTION') || str_contains($capU, 'NOT USED') || str_contains($capU, 'UNUSED')) {
                return true;
            }
            if (str_contains($capU, 'TEST') || str_contains($capU, 'RESET') || str_contains($capU, 'DIAGNOSTIC')) {
                return true;
            }
        }

        // Conservative default: not technical
        return false;
    }
}
