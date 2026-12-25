<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Tests;

use AalijDev\PrintFallback\Drivers\CupsSpoolerDriver;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use PHPUnit\Framework\TestCase;

final class CupsSpoolerDriverTest extends TestCase
{
    public function testBuildCommandIncludesOptionTerminatorBeforeFilename(): void
    {
        $driver = new CupsSpoolerDriver(printerName: 'office-laser', timeout: 15.0);
        $options = new PrintJobOptions(
            copies: 2,
            duplex: true,
            colorMode: 'color',
            media: 'A4',
            collate: true,
            jobName: 'Summary',
        );

        $command = $driver->buildCommand('-leading-dash.pdf', $options);

        self::assertSame([
            'lp',
            '-d', 'office-laser',
            '-n', '2',
            '-t', 'Summary',
            '-o', 'media=A4',
            '-o', 'sides=two-sided-long-edge',
            '-o', 'print-color-mode=color',
            '-o', 'Collate=True',
            '--',
            '-leading-dash.pdf',
        ], $command);
    }

    public function testBuildCommandOmitsDestinationWhenPrinterEmpty(): void
    {
        $driver = new CupsSpoolerDriver();
        $options = new PrintJobOptions(duplex: false, colorMode: 'monochrome', collate: false);

        $command = $driver->buildCommand('/tmp/doc.pdf', $options);

        self::assertNotContains('-d', $command);
        self::assertContains('sides=one-sided', $command);
        self::assertContains('print-color-mode=monochrome', $command);
        self::assertContains('Collate=False', $command);
        self::assertSame('--', $command[count($command) - 2]);
        self::assertSame('/tmp/doc.pdf', $command[count($command) - 1]);
    }

    public function testReturnsFailureForMissingPdf(): void
    {
        $driver = new CupsSpoolerDriver();
        $result = $driver->print('/tmp/missing-spooler-test.pdf', new PrintJobOptions());

        self::assertFalse($result->ok);
        self::assertSame('cups_spooler', $result->driver);
        self::assertStringContainsString('missing or unreadable', $result->message);
    }
}
