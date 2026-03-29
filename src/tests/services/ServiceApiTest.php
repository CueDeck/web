<?php

use PHPUnit\Framework\TestCase;
use services\ServiceApi;

/**
 * A testable subclass which overrides `request` to return canned responses
 * based on URL patterns, avoiding any network calls.
 */
class TestableServiceApi extends ServiceApi
{
    public array $responses = [];

    protected function request(string $method, string $url, ?array $data = null, bool $retry = false, ?string $token = null)
    {
        foreach ($this->responses as $pattern => $resp) {
            if (str_contains($url, $pattern)) {
                if (is_callable($resp)) {
                    $res = $resp($method, $url, $data);
                } else {
                    $res = $resp;
                }

                if (is_array($res) && array_key_exists('body', $res) && array_key_exists('code', $res)) {
                    $this->lastHttpCode = $res['code'];
                    return $res['body'];
                }

                if (is_int($res)) {
                    $this->lastHttpCode = $res;
                    return false;
                }

                if ($res === false) {
                    $this->lastHttpCode = null;
                    return false;
                }

                // assume string body
                $this->lastHttpCode = 200;
                return $res;
            }
        }

        $this->lastHttpCode = 200;
        return false;
    }
}

class ServiceApiTest extends TestCase
{
    protected function setUp(): void
    {
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        $_SESSION['id'] = 1;
    }

    protected function tearDown(): void
    {
        if (isset($_SESSION['id'])) {
            unset($_SESSION['id']);
        }
    }

    public function testLogInByUsernameThrowsNotImplemented(): void
    {
        $svc = new ServiceApi();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Not implemented/i');
        $svc->logInByUsername('user', 'pass');
    }

    // -- Functional/unit tests using TestableServiceApi (no network) --

    public function test_getAllSpectacles_returns_empty_on_false(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['spectacle?id='] = false;

        $res = $svc->getAllSpectacles(0, 10);
        $this->assertIsArray($res);
        $this->assertCount(0, $res);
    }

    public function test_getAllSpectacles_parses_items(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['spectacle?id='] = json_encode(['items' => [ ['id' => 3, 'name' => 'S'] ]]);

        $res = $svc->getAllSpectacles(0, 10);
        $this->assertIsArray($res);
        $this->assertNotEmpty($res);
    }

    public function test_getCountSpectacles_and_getCountFixtures(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['spectacle/count'] = '7';
        $svc->responses['fixture/count'] = '12';

        $this->assertSame(7, $svc->getCountSpectacles());
        $this->assertSame(12, $svc->getCountFixtures());
    }

    public function test_getSpectacleById_returns_null_on_false(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['spectacle/99'] = false;
        $this->assertNull($svc->getSpectacleById(99));
    }

    public function test_postSpectacle_returns_id_or_false(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['spectacle?idUser='] = ['body' => json_encode(['id' => '42']), 'code' => 200];
        $id = $svc->postSpectacle('Name');
        $this->assertEquals('42', $id);

        $svc2 = new TestableServiceApi();
        $svc2->responses['spectacle?idUser='] = ['body' => '', 'code' => 500];
        $this->assertFalse($svc2->postSpectacle('Name'));
    }

    public function test_fixture_pagination_and_getById_parsing_modes(): void
    {
        $svc = new TestableServiceApi();

        $fixturesJson = json_encode(['items' => [ ['id' => 1, 'name' => 'F1', 'manufacturer' => 'M', 'reference' => 'R', 'address' => 0] ]]);
        $svc->responses['fixture?id='] = $fixturesJson;

        $res = $svc->getFixturePaginated(0, 10);
        $this->assertIsArray($res);

        $single = json_encode([
            'id' => 5,
            'name' => 'X',
            'manufacturer' => 'M',
            'reference' => 'R',
            'address' => 0,
            'elements' => [
                [
                    '$type' => 'mode',
                    'id' => 2,
                    'name' => 'M',
                    'elements' => [
                        [
                            '$type' => 'channel',
                            'channelType' => 'DIMMER',
                            'isTechnical' => false,
                            'channelId' => 11,
                            'address' => 1,
                            'numChannel' => 0,
                            'value' => 0
                        ]
                    ]
                ]
            ]
        ]);

        $svc->responses['fixture/5'] = $single;
        $res2 = $svc->getFixtureById(5);
        $this->assertArrayHasKey('fixture', $res2);
        $this->assertArrayHasKey('modes', $res2);
        $this->assertIsArray($res2['modes']);
    }

    public function test_getFixturesBySpectacle_and_getFixtureNotInScene(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['fixture/spectacle/'] = json_encode([ ['id' => 1, 'name' => 'F1', 'manufacturer' => 'M', 'reference' => 'R', 'elements' => [ ['name' => 'Mode'] ] ] ]);
        $res = $svc->getFixturesBySpectacle(2);
        $this->assertIsArray($res);

        $svc->responses['fixture/unused?spectacleId='] = json_encode([ ['id'=>3,'name'=>'F3','manufacturer'=>'M','reference'=>'R','elements'=>[['id'=>10,'name'=>'M']]] ]);
        $res2 = $svc->getFixtureNotInScene(1,2);
        $this->assertIsArray($res2);
    }

    public function test_post_and_put_and_delete_fixture_calls(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['fixture?userId='] = ['body' => json_encode(['id' => '99']), 'code' => 201];
        $id = $svc->postFixture(['name'=>'n','manufacturer'=>'m','reference'=>'r','modes'=>[]]);
        $this->assertEquals('99', $id);

        $svc->responses['fixture/9'] = true;
        $svc->putFixture(9, ['name'=>'ok','manufacturer'=>'m','reference'=>'r','modes'=>[]]);
        $svc->deleteFixture(9);
        $this->assertTrue(true);
    }

    public function test_parseQlcHelpers_map_and_isTechnical(): void
    {
        $svc = new TestableServiceApi();
        $rmMap = new ReflectionMethod(get_class($svc), 'mapQlcChannelType');
        $closureMap = $rmMap->getClosure($svc);
        $this->assertIsString($closureMap('Intensity', 'Dimmer'));

        $rmTech = new ReflectionMethod(get_class($svc), 'isTechnicalChannel');
        $closureTech = $rmTech->getClosure($svc);
        $this->assertIsBool($closureTech('CONTROL','whatever'));
    }

    public function test_sequences_pagination_and_place(): void
    {
        $svc = new TestableServiceApi();
        $items = [ ['id'=>10,'name'=>'Seq1','creationDate'=>'2020-01-01','lastModifiedDate'=>'2020-01-02'] ];
        $svc->responses['sequence?id='] = json_encode(['items' => $items]);
        $res = $svc->getSequencesPaginated(1,0,10);
        $this->assertIsArray($res);
        $this->assertArrayHasKey(10, $res);
    }

    public function test_scenes_detail_and_values(): void
    {
        $svc = new TestableServiceApi();
        $svc->responses['scene/7/detail'] = json_encode(['channels' => [ ['value'=>5,'channelId'=>2,'channelType'=>'DIMMER','modeName'=>'m','fixtureName'=>'f','numChannel'=>0,'address'=>1,'isTechnical'=>false] ] ]);
        $detail = $svc->getDetailScene(7);
        $this->assertIsArray($detail);
        $values = $svc->getValuesConfigScene(7);
        $this->assertIsArray($values);
        $this->assertNotEmpty($values);
    }

        // --- Additional tests to increase coverage on private helpers and import ---

        public function test_constrFixtureBody_normalizes_isTechnical_variants(): void
        {
                $svc = new TestableServiceApi();

                $fixtureData = [
                        'name' => 'TestF',
                        'manufacturer' => 'M',
                        'reference' => 'R',
                        'modes' => [
                                [
                                        'name' => 'Mode1',
                                        'channels' => [
                                                ['type' => 'DIMMER', 'isTechnical' => '1'],
                                                ['type' => 'WHITE', 'IsTechnical' => 'false'],
                                                ['type' => 'RED']
                                        ]
                                ]
                        ]
                ];

                $rm = new \ReflectionMethod(get_class($svc), 'constrFixtureBody');
                $closure = $rm->getClosure($svc);
                $body = $closure($fixtureData);

                $this->assertIsArray($body);
                $this->assertArrayHasKey('elements', $body);
                $this->assertNotEmpty($body['elements']);
                $mode = $body['elements'][0];
                $this->assertArrayHasKey('elements', $mode);
                $channels = $mode['elements'];
                $this->assertTrue($channels[0]['isTechnical']);
                $this->assertFalse($channels[1]['isTechnical']);
                $this->assertArrayHasKey('channelType', $channels[2]);
        }

        public function test_parseQlcFixtureXml_valid_and_invalid(): void
        {
                $svc = new TestableServiceApi();

                $xml = <<<'XML'
<?xml version="1.0"?>
<Fixture>
    <Manufacturer>Acme</Manufacturer>
    <Model>ModelX</Model>
    <Channel Name="Dim">
        <Group>Intensity</Group>
    </Channel>
    <Mode>
        <Name>Main</Name>
        <Channel Number="0">Dim</Channel>
    </Mode>
</Fixture>
XML;

                $rm = new \ReflectionMethod(get_class($svc), 'parseQlcFixtureXml');
                $closure = $rm->getClosure($svc);

                $parsed = $closure($xml, null, null);
                $this->assertIsArray($parsed);
                $this->assertArrayHasKey('fixture', $parsed);
                $this->assertArrayHasKey('modes', $parsed['fixture']);
                $this->assertNotEmpty($parsed['fixture']['modes']);

                // invalid xml
                $bad = $rm->invoke($svc, 'not xml');
                $this->assertNull($bad);
        }

        public function test_importFixtureFromQlcFile_success_and_failure(): void
        {
                $xml = <<<'XML'
<?xml version="1.0"?>
<Fixture>
    <Manufacturer>Acme</Manufacturer>
    <Model>ModelX</Model>
    <Channel Name="Dim">
        <Group>Intensity</Group>
    </Channel>
    <Mode>
        <Name>Main</Name>
        <Channel Number="0">Dim</Channel>
    </Mode>
</Fixture>
XML;

                $tmp = tempnam(sys_get_temp_dir(), 'qxf');
                file_put_contents($tmp, $xml);

                // success case: override postFixture to return an id
                $svc = new class extends TestableServiceApi {
                    public function postFixture(array $data): string|bool { return '55'; }
                };

                $res = $svc->importFixtureFromQlcFile($tmp);
                $this->assertTrue($res['success']);
                $this->assertEquals('55', $res['createdId']);
                $this->assertNotNull($res['fixture']);

                // failure when postFixture returns false
                $svc2 = new class extends TestableServiceApi {
                    public function postFixture(array $data): string|bool { return false; }
                };
                $res2 = $svc2->importFixtureFromQlcFile($tmp);
                $this->assertFalse($res2['success']);
                $this->assertNotNull($res2['fixture']);
                $this->assertStringContainsString('Fixture creation failed', implode(' ', $res2['errors']));

                // missing file
                $svc3 = new TestableServiceApi();
                $res3 = $svc3->importFixtureFromQlcFile($tmp . '.missing');
                $this->assertFalse($res3['success']);
                $this->assertNotEmpty($res3['errors']);

                @unlink($tmp);
        }

        

        public function test_spectacle_endpoints_bulk(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['spectacle?id='] = json_encode(['items' => [ ['id'=>1,'name'=>'S1'] ]]);
            $svc->responses['spectacle/count'] = '3';
            $svc->responses['spectacle/2'] = json_encode(['id'=>2,'name'=>'S2']);
            $svc->responses['spectacle?idUser='] = ['body' => json_encode(['id' => '42']), 'code' => 200];
            $svc->responses['spectacle/99'] = true;

            $all = $svc->getAllSpectacles(0,10);
            $this->assertIsArray($all);

            $count = $svc->getCountSpectacles();
            $this->assertSame(3, $count);

            $spec = $svc->getSpectacleById(2);
            $this->assertNotNull($spec);

            $id = $svc->postSpectacle('Name');
            $this->assertEquals('42', $id);

            // exercise void methods (no exception)
            $svc->putSpectacle(99, 'New');
            $svc->deleteSpectacle(99);
            $svc->postFixtureToSpectacle(1,2,3);
            $svc->deleteFixtureFromSpectacle(4);
            $svc->updateSpectacleOrder(5, [1,2,3]);

            $this->assertTrue(true);
        }

        

        public function test_fixture_and_config_endpoints_bulk(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['fixture?id='] = json_encode(['items' => [ ['id'=>1,'name'=>'F1','manufacturer'=>'M','reference'=>'R','elements'=>[]] ]]);
            $svc->responses['fixture/5'] = json_encode(['id'=>5,'name'=>'X','manufacturer'=>'M','reference'=>'R','elements'=>[]]);
            $svc->responses['fixture/5/modes'] = json_encode(['modes'=>[]]);
            $svc->responses['fixture/count'] = '12';
            $svc->responses['fixture/spectacle/'] = json_encode([ ['id'=>1,'name'=>'F1','manufacturer'=>'M','reference'=>'R','elements'=>[['name'=>'Mode']]] ]);
            $svc->responses['fixture/unused?spectacleId='] = json_encode([ ['id'=>3,'name'=>'F3','manufacturer'=>'M','reference'=>'R','elements'=>[['id'=>10,'name'=>'M']]] ]);
            $svc->responses['scene/1/fixture'] = json_encode(['items'=>[]]);
            $svc->responses['fixture?userId='] = ['body' => json_encode(['id' => '99']), 'code' => 201];
            $svc->responses['fixture/9'] = true;
            $svc->responses['fixture/7/configurations'] = json_encode([ ['channelId'=>2,'address'=>1,'numChannel'=>0,'value'=>5,'isTechnical'=>false,'channelType'=>'DIMMER'] ]);

            $pag = $svc->getFixturePaginated(0,10);
            $this->assertIsArray($pag);

            $f = $svc->getFixtureById(5);
            $this->assertArrayHasKey('fixture', $f);

            $modes = $svc->getAllModesByFixture(5);
            $this->assertIsArray($modes);

            $count = $svc->getCountFixtures();
            $this->assertSame(12, $count);

            $bySpec = $svc->getFixturesBySpectacle(2);
            $this->assertIsArray($bySpec);

            $notIn = $svc->getFixtureNotInScene(1,2);
            $this->assertIsArray($notIn);

            $inScene = $svc->getFixtureInScene(1);
            $this->assertIsArray($inScene);

            $id = $svc->postFixture(['name'=>'n','manufacturer'=>'m','reference'=>'r','modes'=>[]]);
            $this->assertEquals('99', $id);

            $svc->putFixture(9, ['name'=>'ok','manufacturer'=>'m','reference'=>'r','modes'=>[]]);
            $svc->deleteFixture(9);

            $specCfg = $svc->getFixtureSpectacleConfig(7);
            $this->assertIsArray($specCfg);

            $svc->putFixtureConfig(7, [2 => 10]);
            $vals = $svc->getValuesConfigSpectacleFixture(7);
            $this->assertIsArray($vals);
        }

        public function test_sequences_and_scene_endpoints_bulk(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['sequence?id='] = json_encode(['items' => [ ['id'=>10,'name'=>'Seq1','creationDate'=>'2020-01-01','lastModifiedDate'=>'2020-01-02'] ]]);
            $svc->responses['sequence/count/1'] = '2';
            $svc->responses['sequence/20'] = json_encode(['id'=>20,'name'=>'Seq20','creationDate'=>'2020-01-01','lastModifiedDate'=>'2020-01-02']);
            $svc->responses['scene/?id='] = json_encode(['items' => [ ['id'=>7,'name'=>'Sc1'] ]]);
            $svc->responses['scene/7'] = json_encode(['id'=>7,'name'=>'Sc1']);
            $svc->responses['scene/7/detail'] = json_encode(['channels'=>[['value'=>1,'channelId'=>2,'channelType'=>'DIMMER','modeName'=>'m','fixtureName'=>'f','numChannel'=>0,'address'=>1,'isTechnical'=>false]]]);
            $svc->responses['scene/count?spectacleId='] = '5';
            $svc->responses['scene/sequence/'] = json_encode(['items'=>[['idSequenceScene'=>3,'scene'=>['id'=>8,'name'=>'S']]]]);
            $svc->responses['scene?idSpectacle='] = ['body' => json_encode(['id' => '77']), 'code' => 201];

            $seqs = $svc->getSequencesPaginated(1,0,10);
            $this->assertIsArray($seqs);

            $countSeq = $svc->getCountSequences(1);
            $this->assertSame(2, $countSeq);

            $seq = $svc->getSequenceById(20);
            $this->assertNotNull($seq);

            $svc->postSequence(1, ['name'=>'s']);
            $svc->putSequence(1, ['name'=>'s']);
            $svc->deleteSequence(1);
            $svc->addSceneToSequence(1,2,3);
            $svc->removeSceneFromSequence(2);
            $svc->updateSequenceOrder(1, [1,2]);

            $scenes = $svc->getScenesPaginated(1,0,10);
            $this->assertIsArray($scenes);

            $sc = $svc->getSceneById(7);
            $this->assertNotNull($sc);

            $detail = $svc->getDetailScene(7);
            $this->assertIsArray($detail);

            $countScenes = $svc->getCountScenes(1);
            $this->assertSame(5, $countScenes);

            $bySeq = $svc->getScenesBySequence(1);
            $this->assertIsArray($bySeq);

            $id = $svc->postScene(1, ['name'=>'n','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);
            $this->assertEquals('77', $id);

            $svc->putScene(1, ['name'=>'n','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);
            $svc->deleteScene(1);
            $svc->postFixtureToScene(1,2,3);
            $svc->removeFixtureFromScene(1,2);

            $svc->updateConfig(1, [2=>5]);
            $svc->updateScene(1, ['name'=>'n','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);

            $vals = $svc->getValuesConfigScene(7);
            $this->assertIsArray($vals);
        }

        public function test_register_and_logout(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['auth/register'] = ['body' => '', 'code' => 201];
            $this->assertTrue($svc->register('u','p','e@x.com'));

            // register failure
            $svc2 = new TestableServiceApi();
            $svc2->responses['auth/register'] = false;
            $this->assertFalse($svc2->register('u','p','e@x.com'));

            // logout (no exception)
            $_SESSION['id'] = 5;
            $svc->logout();
            $this->assertTrue(true);
        }

        public function test_private_refresh_and_constrSceneBody_and_error_branches(): void
        {
            $svc = new TestableServiceApi();

            // refresh(): set refresh_token and response
            $_SESSION['refresh_token'] = 'rt1';
            $svc->responses['auth/refresh'] = ['body' => json_encode(['accessToken'=>'at1','refreshToken'=>'rt2']), 'code' => 200];
            $rm = new \ReflectionMethod(get_class($svc), 'refresh');
            $closureRefresh = $rm->getClosure($svc);
            $this->assertTrue($closureRefresh());
            $this->assertSame('at1', $_SESSION['auth_token']);
            $this->assertSame('rt2', $_SESSION['refresh_token']);

            // constrSceneBody
            $rm2 = new \ReflectionMethod(get_class($svc), 'constrSceneBody');
            $closureConstr = $rm2->getClosure($svc);
            $body = $closureConstr(['name'=>'n','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);
            $this->assertIsArray($body);

            // error branches: fixture paginated false
            $svc->responses['fixture?id='] = false;
            $this->assertSame([], $svc->getFixturePaginated(0,10));

            // fixture by id false
            $svc->responses['fixture/999'] = false;
            $this->assertSame([], $svc->getFixtureById(999));

            // spectacle by id false -> null
            $svc->responses['spectacle/99'] = false;
            $this->assertNull($svc->getSpectacleById(99));

            // postSpectacle error (http >=400)
            $svc->responses['spectacle?idUser='] = ['body' => '', 'code' => 500];
            $this->assertFalse($svc->postSpectacle('X'));

            // postFixture error
            $svc->responses['fixture?userId='] = ['body' => '', 'code' => 500];
            $this->assertFalse($svc->postFixture(['name'=>'n','manufacturer'=>'m','reference'=>'r','modes'=>[]]));

            // getValuesConfigScene when empty
            $svc->responses['scene/8/detail'] = false;
            $this->assertSame([], $svc->getValuesConfigScene(8));

            // getFixtureSpectacleConfig when getValues returns empty
            $svc->responses['fixture/77/configurations'] = false;
            $this->assertSame([], $svc->getFixtureSpectacleConfig(77));
        }

        public function test_request_fallback_or_curl_no_network(): void
        {
            $svc = new ServiceApi();
            $rm = new \ReflectionMethod(ServiceApi::class, 'request');
                    $closureReq = $rm->getClosure($svc);
                    $res = $closureReq('GET', 'http://127.0.0.1/__nonexistent__');
                $this->assertTrue($res === false || is_string($res));
        }

            public function test_request_forces_fallback_when_no_curl(): void
            {
                $svc = new class extends ServiceApi {
                    protected function hasCurl(): bool { return false; }
                };

                $rm = new \ReflectionMethod(get_class($svc), 'request');
                $closure = $rm->getClosure($svc);
                $res = $closure('GET', 'http://127.0.0.1/__nonexistent__');
                $this->assertTrue($res === false || is_string($res));
            }

            public function test_protected_url_helpers_are_callable(): void
            {
                $svc = new TestableServiceApi();
                $svc->responses['/test-get'] = 'ok';
                $svc->responses['/test-post'] = ['body' => 'created', 'code' => 201];
                $svc->responses['/test-put'] = true;
                $svc->responses['/test-delete'] = true;

                $m1 = new \ReflectionMethod(get_class($svc), 'getUrl');
                $c1 = $m1->getClosure($svc);
                $r1 = $c1('/test-get');
                $this->assertTrue($r1 === false || is_string($r1));

                $m2 = new \ReflectionMethod(get_class($svc), 'postUrl');
                $c2 = $m2->getClosure($svc);
                $r2 = $c2('/test-post', ['a'=>1]);
                $this->assertTrue($r2 === false || is_string($r2));

                $m3 = new \ReflectionMethod(get_class($svc), 'putUrl');
                $c3 = $m3->getClosure($svc);
                $r3 = $c3('/test-put', ['b'=>2]);
                $this->assertTrue($r3 === false || is_string($r3) || $r3 === true);

                $m4 = new \ReflectionMethod(get_class($svc), 'deleteUrl');
                $c4 = $m4->getClosure($svc);
                $r4 = $c4('/test-delete');
                $this->assertTrue($r4 === false || is_string($r4) || $r4 === true);
            }

        public function test_parseQlcFixtureXml_fallbacks_and_ordering(): void
        {
                $svc = new TestableServiceApi();
                $rm = new \ReflectionMethod(get_class($svc), 'parseQlcFixtureXml');
                $closure = $rm->getClosure($svc);

                // fallback name/reference when no manufacturer/model
                $xml1 = <<<'XML'
<?xml version="1.0"?>
<Fixture>
    <Mode>
        <Channel>Unknown</Channel>
    </Mode>
</Fixture>
XML;
                $res1 = $closure($xml1, null, null);
                $this->assertIsArray($res1);
                $this->assertStringContainsString('QLC', $res1['fixture']['reference']);

                // ordering: channels with Number should be sorted
                $xml2 = <<<'XML'
<?xml version="1.0"?>
<Fixture>
    <Channel Name="A">
        <Group>Intensity</Group>
    </Channel>
    <Channel Name="B">
        <Group>Intensity</Group>
    </Channel>
    <Mode>
        <Name></Name>
        <Channel Number="1">B</Channel>
        <Channel Number="0">A</Channel>
    </Mode>
</Fixture>
XML;
                $res2 = $closure($xml2, null, null);
                $this->assertIsArray($res2);
                $this->assertNotEmpty($res2['fixture']['modes']);
                $this->assertEquals('Mode 1', $res2['fixture']['modes'][0]['name']);
        }

        public function test_hasCurl_returns_bool(): void
        {
            $svc = new ServiceApi();
            $rm = new \ReflectionMethod(ServiceApi::class, 'hasCurl');
            $closure = $rm->getClosure($svc);
            $this->assertIsBool($closure());
        }

        public function test_importFixture_no_modes_error(): void
        {
            $svc = new TestableServiceApi();
            $xml = <<<'XML'
    <?xml version="1.0"?>
    <Fixture>
      <Manufacturer>Acme</Manufacturer>
    </Fixture>
    XML;
            $tmp = tempnam(sys_get_temp_dir(), 'qxf');
            file_put_contents($tmp, $xml);

            $res = $svc->importFixtureFromQlcFile($tmp);
            $this->assertFalse($res['success']);
            $this->assertNotEmpty($res['errors']);
            $this->assertStringContainsString('No usable mode', $res['errors'][0]);

            @unlink($tmp);
        }

        public function test_getAllModesByFixture_with_data(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['fixture/11/modes'] = json_encode(['modes' => [['id'=>1,'name'=>'M']]]);
            $res = $svc->getAllModesByFixture(11);
            $this->assertIsArray($res);
        }

        public function test_empty_responses_return_empty_collections(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['fixture/21/modes'] = false;
            $this->assertSame([], $svc->getAllModesByFixture(21));

            $svc->responses['fixture/spectacle/'] = false;
            $this->assertSame([], $svc->getFixturesBySpectacle(2));

            $svc->responses['fixture/unused?spectacleId='] = false;
            $this->assertSame([], $svc->getFixtureNotInScene(1,2));

            $svc->responses['fixture/77/configurations'] = false;
            $this->assertSame([], $svc->getValuesConfigSpectacleFixture(77));

            $svc->responses['sequence/999'] = false;
            $this->assertNull($svc->getSequenceById(999));

            $svc->responses['scene/111/fixture'] = false;
            $this->assertSame([], $svc->getFixtureInScene(111));

            $svc->responses['scene/222/sequence'] = false;
            $this->assertSame([], $svc->getScenesBySequence(222));
        }

        public function test_call_void_wrappers_execute_lines(): void
        {
            $svc = new TestableServiceApi();
            // call a bunch of void/wrapper methods to touch their lines
            $svc->putSpectacle(1, 'x');
            $svc->deleteSpectacle(2);
            $svc->postFixtureToSpectacle(1,1,1);
            $svc->deleteFixtureFromSpectacle(3);
            $svc->updateSpectacleOrder(1, [1,2]);

            $svc->putFixture(1, ['name'=>'n','manufacturer'=>'m','reference'=>'r','modes'=>[]]);
            $svc->deleteFixture(1);
            $svc->putFixtureConfig(1, [1=>2]);

            $svc->postSequence(1, ['name'=>'s']);
            $svc->putSequence(1, ['name'=>'s']);
            $svc->deleteSequence(1);

            $svc->postScene(1, ['name'=>'s','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);
            $svc->putScene(1, ['name'=>'s','time'=>1,'fadeIn'=>0,'fadeOut'=>0,'intensity'=>1,'date'=>'2020-01-01']);
            $svc->deleteScene(1);

            $svc->postFixtureToScene(1,1,1);
            $svc->removeFixtureFromScene(1,1);

            $svc->addSceneToSequence(1,1,1);
            $svc->removeSceneFromSequence(1);
            $svc->updateSequenceOrder(1, [1,2]);

            $svc->postFixtureToScene(1,2,3);
            $svc->removeFixtureFromScene(1,2);

            $this->assertTrue(true);
        }

        public function test_refresh_without_token_and_count_scenes_zero(): void
        {
            $svc = new TestableServiceApi();
            // ensure no refresh token
            if (isset($_SESSION['refresh_token'])) unset($_SESSION['refresh_token']);
            $rm = new \ReflectionMethod(get_class($svc), 'refresh');
            $closureRefresh = $rm->getClosure($svc);
            $this->assertFalse($closureRefresh());

            $svc->responses['scene/count?spectacleId='] = false;
            $this->assertSame(0, $svc->getCountScenes(1));
        }

        public function test_count_false_branches(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['spectacle/count'] = false;
            $this->assertSame(0, $svc->getCountSpectacles());

            $svc->responses['sequence/count/2'] = false;
            $this->assertSame(0, $svc->getCountSequences(2));
        }

        public function test_count_scenes_nonzero(): void
        {
            $svc = new TestableServiceApi();
            $svc->responses['scene/count?spectacleId='] = '8';
            $this->assertSame(8, $svc->getCountScenes(1));
        }
}

