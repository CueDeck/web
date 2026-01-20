<?php

use PHPUnit\Framework\TestCase;
use services\ServiceApi;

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

    public function testGetFixturePaginatedReturnsEmptyOnFalse()
    {
        $svc = new class extends ServiceApi {
            protected function getUrl(string $url) { return false; }
        };

        $result = $svc->getFixturePaginated(0, 10);
        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    public function testGetFixturePaginatedParsesItems()
    {
        $payload = [
            'items' => [
                [ 'id' => 1, 'name' => 'F1', 'manufacturer' => 'M', 'reference' => 'R' ],
                [ 'id' => 2, 'name' => 'F2', 'manufacturer' => 'M2', 'reference' => 'R2' ],
            ]
        ];

        $svc = new class($payload) extends ServiceApi {
            private $payload;
            public function __construct($p) { $this->payload = $p; }
            protected function getUrl(string $url) { return json_encode($this->payload); }
        };

        $result = $svc->getFixturePaginated(0, 10);
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertSame('F1', $result[0]->getName());
        $this->assertSame('F2', $result[1]->getName());
    }

    public function testGetFixtureByIdParsesModesAndChannels()
    {
        $fixture = [
            'id' => 5,
            'name' => 'Fx',
            'manufacturer' => 'Man',
            'reference' => 'Ref',
            'elements' => [
                [
                    '$type' => 'mode',
                    'id' => 11,
                    'name' => 'Mode A',
                    'elements' => [
                        [
                            '$type' => 'channel',
                            'id' => 100,
                            'channelType' => 'DIMMER',
                            'isTechnical' => true
                        ],
                        [
                            '$type' => 'channel',
                            'id' => 101,
                            'channelType' => 'PAN',
                            'isTechnical' => false
                        ]
                    ]
                ]
            ]
        ];

        $svc = new class($fixture) extends ServiceApi {
            private $fixture;
            public function __construct($f) { $this->fixture = $f; }
            protected function getUrl(string $url) { return json_encode($this->fixture); }
        };

        $res = $svc->getFixtureById(5);
        $this->assertArrayHasKey('fixture', $res);
        $this->assertArrayHasKey('modes', $res);
        $this->assertEquals(1, count($res['modes']));
        $mode = $res['modes'][0];
        $this->assertEquals('Mode A', $mode['name']);
        $this->assertEquals(2, $mode['channelCount']);
        $this->assertEquals(1, $mode['channel'][0]['IsTechnical']);
        $this->assertEquals(0, $mode['channel'][1]['IsTechnical']);
    }

    public function testPostFixtureReturnsIdOrFalse()
    {
        $fixtureData = [
            'name' => 'X',
            'manufacturer' => 'M',
            'reference' => 'R',
            'modes' => []
        ];

        $svcOk = new class('{"id":"123"}') extends ServiceApi {
            private $resp;
            public function __construct($r) { $this->resp = $r; }
            protected function postUrl(string $url, array $data) { return $this->resp; }
        };

        $this->assertSame('123', $svcOk->postFixture($fixtureData));

        $svcFail = new class extends ServiceApi {
            protected function postUrl(string $url, array $data) { return false; }
        };
        $this->assertFalse($svcFail->postFixture($fixtureData));
    }

    public function testPutAndDeleteCallters()
    {
        $captured = [];
        $svc = new class($captured) extends ServiceApi {
            private $captured;
            public function __construct(&$c) { $this->captured = &$c; }
            protected function putUrl(string $url, array $data) { $this->captured[] = ['put',$url,$data]; return true; }
            protected function deleteUrl(string $url) { $this->captured[] = ['del',$url]; return true; }
        };

        $svc->putFixture(7, ['name' => 'A', 'manufacturer'=>'M','reference'=>'R','modes'=>[]]);
        $svc->deleteFixture(9);

        $this->assertCount(2, $captured);
        $this->assertSame('put', $captured[0][0]);
        $this->assertStringContainsString('/api/v2/fixture/7', $captured[0][1]);
        $this->assertSame('del', $captured[1][0]);
        $this->assertStringContainsString('/api/v2/fixture/9', $captured[1][1]);
    }

    public function testHelpersWorkWithDataUrl()
    {
        $svc = new class extends ServiceApi {
            public function callGetUrl(string $u) { return parent::getUrl($u); }
            public function callPostUrl(string $u, array $d) { return parent::postUrl($u, $d); }
            public function callPutUrl(string $u, array $d) { return parent::putUrl($u, $d); }
            public function callDeleteUrl(string $u) { return parent::deleteUrl($u); }
        };

        $this->assertSame('hello', $svc->callGetUrl('data://text/plain,hello'));
        $this->assertSame('payload', $svc->callPostUrl('data://text/plain,payload', ['a'=>1]));
        $this->assertSame('put', $svc->callPutUrl('data://text/plain,put', ['a'=>2]));
        $this->assertSame('del', $svc->callDeleteUrl('data://text/plain,del'));
    }

    public function testAllNotImplementedMethodsThrowButAreCovered()
    {
        $svc = new ServiceApi();

        $methods = [
            fn() => $svc->getAllSpectacles(),
            fn() => $svc->getSpectacleById(1),
            fn() => $svc->postSpectacle('n'),
            fn() => $svc->putSpectacle(1, 'n'),
            fn() => $svc->deleteSpectacle(1),
            fn() => $svc->postFixtureToSpectacle(1,2,3),
            fn() => $svc->deleteFixtureFromSpectacle(1),
            fn() => $svc->updateSpectacleOrder(1, [1,2]),
            fn() => $svc->getFixturesBySpectacle(1),
            fn() => $svc->getFixtureNotInScene(1,2),
            fn() => $svc->getFixtureSpectacleConfig(1),
            fn() => $svc->putFixtureConfig(1, []),
            fn() => $svc->runFixtureTest(1),

            fn() => $svc->getSequencesPaginated(1,0,10),
            fn() => $svc->getCountSequences(1),
            fn() => $svc->getSequenceById(1),
            fn() => $svc->postSequence(1, []),
            fn() => $svc->putSequence(1, []),
            fn() => $svc->deleteSequence(1),
            fn() => $svc->addSceneToSequence(1,2,3),
            fn() => $svc->removeSceneFromSequence(1),
            fn() => $svc->updateSequenceOrder(1, [1]),

            fn() => $svc->getScenesPaginated(1,0,10),
            fn() => $svc->getSceneById(1),
            fn() => $svc->getDetailScene(1),
            fn() => $svc->getCountScenes(1),
            fn() => $svc->getScenesBySequence(1),
            fn() => $svc->postScene(1, []),
            fn() => $svc->putScene(1, []),
            fn() => $svc->deleteScene(1),
            fn() => $svc->postFixtureToScene(1,2,3),
            fn() => $svc->removeFixtureFromScene(1,2),
            fn() => $svc->updateConfig(1, []),
            fn() => $svc->updateScene(1, []),
            fn() => $svc->runScene(1),

            fn() => $svc->logInByEmail('a','b'),
            fn() => $svc->logInByUsername('a','b'),
            fn() => $svc->register('u','p','e'),
            fn() => $svc->logout(),
        ];

        foreach ($methods as $callable) {
            try {
                $callable();
                $this->fail('Expected exception for method but none thrown');
            } catch (\Exception $e) {
                $this->assertStringContainsString('Not implemented', $e->getMessage());
            }
        }
    }
}
