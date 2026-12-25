<?php

declare(strict_types=1);

/**
 * This file is part of the RealpadTakeout package
 *
 * https://github.com/Spoje-NET/PHP-Realpad-Takeout
 *
 * (c) Spoje.Net IT s.r.o. <http://spojenenet.cz/>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Run the real script against failing endpoints.
 */
class FailureExitCodeTest extends TestCase
{
    /**
     * A stalled mServer must end with exit code 1 and a report, not with a fatal error.
     */
    public function testStalledMserverProducesErrorReport(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        $pipes = [];
        $server = proc_open(
            [\PHP_BINARY, '-S', $address, __DIR__.'/mserver-mock.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        $report = tempnam(sys_get_temp_dir(), 'report');
        // Ease\Shared picks the config parser by the file extension
        $envFile = $report.'.env';
        touch($envFile);

        try {
            for ($i = 0; $i < 50 && !@fsockopen('tcp://'.$address); ++$i) {
                usleep(100000);
            }

            $script = proc_open(
                [\PHP_BINARY, 'pohoda-bank-to-realpad.php', '-o'.$report, '-e'.$envFile],
                [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
                $pipes,
                __DIR__.'/../src',
                [
                    'POHODA_URL' => 'http://'.$address,
                    'POHODA_USERNAME' => 'test',
                    'POHODA_PASSWORD' => 'test',
                    'POHODA_ICO' => '12345678',
                    'POHODA_TIMEOUT' => '1',
                    'POHODA_RETRY_DELAY' => '1', // '0' counts as unset in Shared::cfg()
                ],
            );
            $exitCode = proc_close($script);

            $result = json_decode((string) file_get_contents($report), true);
            $this->assertSame(1, $exitCode);
            $this->assertSame('error', $result['status']);
            $this->assertStringContainsString('Connection error', $result['message']);
        } finally {
            proc_terminate($server);
            proc_close($server);
            unlink($report);
            unlink($envFile);
        }
    }
}
