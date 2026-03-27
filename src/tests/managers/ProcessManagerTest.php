<?php

use managers\ProcessManager;
use PHPUnit\Framework\TestCase;

// class ProcessManagerTest extends TestCase
// {
//     public function testBuildArtNetPacketProducesValidHeaderAndLength(): void
//     {
//         $pm = new ProcessManager();
//         $payload = [0, 1, 2, 255];

//         // buildArtNetPacket is private in production; use reflection to invoke it without changing code.
//         $ref = new \ReflectionClass($pm);
//         $method = $ref->getMethod('buildArtNetPacket');
//         $closure = $method->getClosure($pm);
//         $packet = $closure($payload);

//         // Header must start with "Art-Net\0" and opcode 0x5000 (ArtDMX)
//         $this->assertStringStartsWith("Art-Net\0", $packet);
//         $this->assertSame(0x50, ord($packet[9]));
//         $this->assertSame(0x00, ord($packet[8]));

//         // Protocol version 14 (0x000e)
//         $this->assertSame(0x00, ord($packet[10]));
//         $this->assertSame(0x0e, ord($packet[11]));

//         // Universe bytes are at 14-15, length bytes at 16-17 (512 bytes payload)
//         $this->assertSame(0x00, ord($packet[14]));
//         $this->assertSame(0x00, ord($packet[15]));
//         $this->assertSame(0x02, ord($packet[16]));
//         $this->assertSame(0x00, ord($packet[17]));

//         // Payload is 512 bytes: first ones reflect input, rest are zero-padded
//         $data = substr($packet, 18);
//         $this->assertSame(512, strlen($data));
//         $bytes = array_map('ord', str_split($data));
//         $this->assertSame([0, 1, 2, 255], array_slice($bytes, 0, 4));
//         $this->assertEquals(0, array_sum(array_slice($bytes, 4)), 'Remaining bytes should be zero');
//     }

//     public function testIsRunningReturnsTrueForCurrentProcessOnPosix(): void
//     {
//         if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
//             $this->markTestSkipped('isRunning current PID test only on POSIX');
//         }

//         $pm = new ProcessManager();
//         $this->assertTrue($pm->isRunning(getmypid()));
//     }

//     public function testRunInBackgroundReturnsPidOnPosix(): void
//     {
//         if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
//             $this->markTestSkipped('runInBackground PID test only on POSIX');
//         }

//         $pm = new ProcessManager();
//         $pid = $pm->runInBackground('sleep 1');

//         $this->assertNotEmpty($pid);
//         $this->assertMatchesRegularExpression('/^\d+$/', (string)$pid);
//     }

//     /*public function testKillStopsProcessOnPosix(): void
//     {
//         if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
//             $this->markTestSkipped('kill test only on POSIX');
//         }

//         $pm = new ProcessManager();
//         $pid = $pm->runInBackground('sleep 2');
//         $this->assertNotEmpty($pid);

//         // Le process vient juste d'être lancé
//         $this->assertTrue($pm->isRunning((int)$pid));

//         $pm->kill((int)$pid);
//         usleep(200000); // 0.2s pour laisser le kill s'appliquer

//         $this->assertFalse($pm->isRunning((int)$pid));
//     }*/

//     public function testLuchBuildsCommandAndDelegatesOnPosix(): void
//     {
//         if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
//             $this->markTestSkipped('luch command capture only on POSIX');
//         }

//         $spy = new class extends ProcessManager {
//             public array $commands = [];
//             public function runInBackground($command)
//             {
//                 $this->commands[] = $command;
//                 return 'spy';
//             }
//         };

//         $spy->luch('RunScene.php', 42);

//         $this->assertCount(1, $spy->commands);
//         $cmd = $spy->commands[0];
//         $this->assertStringContainsString('threads' . DIRECTORY_SEPARATOR . 'RunScene.php', $cmd);
//         $this->assertStringContainsString('42', $cmd);
//         $this->assertStringContainsString('extension=pdo_mysql', $cmd);
//     }
// }
