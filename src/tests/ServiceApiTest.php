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
        $rmMap->setAccessible(true);
        $this->assertIsString($rmMap->invoke($svc, 'Intensity', 'Dimmer'));

        $rmTech = new ReflectionMethod(get_class($svc), 'isTechnicalChannel');
        $rmTech->setAccessible(true);
        $this->assertIsBool($rmTech->invoke($svc, 'CONTROL','whatever'));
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
}

