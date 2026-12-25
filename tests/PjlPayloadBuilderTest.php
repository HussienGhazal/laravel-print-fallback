<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Tests;

use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\Support\PjlPayloadBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PjlPayloadBuilderTest extends TestCase
{
    public function testBuildsValidPjlHeaderAndFooter(): void
    {
        $builder = new PjlPayloadBuilder();
        $options = new PrintJobOptions(
            copies: 3,
            duplex: true,
            colorMode: 'color',
            media: 'Letter',
            collate: true,
            jobName: 'Invoice-2026',
        );

        $header = $builder->buildHeader($options);
        $footer = $builder->buildFooter();

        self::assertStringContainsString("\x1B%-12345X@PJL", $header);
        self::assertStringContainsString('@PJL JOB NAME="Invoice-2026"', $header);
        self::assertStringContainsString('@PJL SET COPIES=3', $header);
        self::assertStringContainsString('@PJL SET DUPLEX=ON', $header);
        self::assertStringContainsString('@PJL SET RENDERMODE=COLOR', $header);
        self::assertStringContainsString('@PJL SET PAPER=LETTER', $header);
        self::assertStringContainsString('@PJL ENTER LANGUAGE=PDF', $header);
        self::assertSame("\x1B%-12345X@PJL EOJ\r\n\x1B%-12345X", $footer);
    }

    public function testSanitizesJobNameAgainstPjlInjection(): void
    {
        $builder = new PjlPayloadBuilder();
        $options = new PrintJobOptions(jobName: "Report\"\r\n@PJL RESET");

        $header = $builder->buildHeader($options);

        self::assertStringContainsString('@PJL JOB NAME="ReportPJL RESET"', $header);
        self::assertStringNotContainsString("\"\r\n@PJL RESET", $header);
    }

    public function testRejectsInvalidCopyCount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PrintJobOptions(copies: 0);
    }

    public function testRejectsUnsupportedColorMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PrintJobOptions(colorMode: 'sepia');
    }
}
