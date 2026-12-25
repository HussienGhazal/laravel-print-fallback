<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Tests;

use AalijDev\PrintFallback\Contracts\PrintDriverInterface;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;
use AalijDev\PrintFallback\PrintRouter;
use PHPUnit\Framework\TestCase;

final class PrintRouterTest extends TestCase
{
    public function testFallsBackToBrowserIframeWhenAllLanDriversFail(): void
    {
        $tcp = $this->fakeDriver('raw_tcp', new PrintResult(false, 'raw_tcp', 'Connection refused'));
        $spooler = $this->fakeDriver('cups_spooler', new PrintResult(false, 'cups_spooler', 'lp unavailable'));

        $router = new PrintRouter(drivers: [$tcp, $spooler], mode: 'auto');
        $result = $router->route('/tmp/any.pdf', new PrintJobOptions());

        self::assertTrue($result->ok);
        self::assertSame('browser_fallback', $result->driver);
        self::assertSame('browser_iframe', $result->fallbackAction);
        self::assertCount(2, $result->attempts);
        self::assertSame('raw_tcp', $result->attempts[0]->driver);
        self::assertFalse($result->attempts[0]->succeeded);
        self::assertSame('cups_spooler', $result->attempts[1]->driver);
        self::assertFalse($result->attempts[1]->succeeded);
    }

    public function testStopsAtFirstSuccessfulDriver(): void
    {
        $calledSecond = false;
        $tcp = $this->fakeDriver('raw_tcp', new PrintResult(true, 'raw_tcp', 'Sent'));
        $spooler = new class($calledSecond) implements PrintDriverInterface {
            public function __construct(private bool &$called)
            {
            }

            public function name(): string
            {
                return 'cups_spooler';
            }

            public function print(string $pdfPath, PrintJobOptions $options): PrintResult
            {
                $this->called = true;
                return new PrintResult(true, 'cups_spooler', 'Should not run');
            }
        };

        $router = new PrintRouter(drivers: [$tcp, $spooler], mode: 'auto');
        $result = $router->route('/tmp/any.pdf');

        self::assertTrue($result->ok);
        self::assertSame('raw_tcp', $result->driver);
        self::assertNull($result->fallbackAction);
        self::assertFalse($calledSecond);
        self::assertCount(1, $result->attempts);
    }

    public function testSimulationModeValidatesWithoutCallingLanDrivers(): void
    {
        $pdfFile = tempnam(sys_get_temp_dir(), 'print_sim_');
        self::assertNotFalse($pdfFile);
        file_put_contents($pdfFile, '%PDF-1.4 simulated payload');

        try {
            $called = false;
            $tcp = new class($called) implements PrintDriverInterface {
                public function __construct(private bool &$called)
                {
                }

                public function name(): string
                {
                    return 'raw_tcp';
                }

                public function print(string $pdfPath, PrintJobOptions $options): PrintResult
                {
                    $this->called = true;
                    return new PrintResult(true, 'raw_tcp', 'Unexpected call');
                }
            };

            $router = new PrintRouter(drivers: [$tcp], mode: 'simulation');
            $result = $router->route($pdfFile, new PrintJobOptions(copies: 2, jobName: 'DryRun'));

            self::assertTrue($result->ok);
            self::assertSame('simulation', $result->driver);
            self::assertFalse($called);
            self::assertSame(strlen('%PDF-1.4 simulated payload'), $result->meta['bytes']);
            self::assertSame(hash('sha256', '%PDF-1.4 simulated payload'), $result->meta['sha256']);
        } finally {
            @unlink($pdfFile);
        }
    }

    public function testReturnsBrowserFallbackImmediatelyWhenNoDriversConfigured(): void
    {
        $router = new PrintRouter(drivers: [], mode: 'auto');
        $result = $router->route('/tmp/cloud.pdf');

        self::assertTrue($result->ok);
        self::assertSame('browser_fallback', $result->driver);
        self::assertSame('browser_iframe', $result->fallbackAction);
        self::assertCount(0, $result->attempts);
    }

    private function fakeDriver(string $name, PrintResult $return): PrintDriverInterface
    {
        return new class($name, $return) implements PrintDriverInterface {
            public function __construct(
                private readonly string $driverName,
                private readonly PrintResult $response,
            ) {
            }

            public function name(): string
            {
                return $this->driverName;
            }

            public function print(string $pdfPath, PrintJobOptions $options): PrintResult
            {
                return $this->response;
            }
        };
    }
}
