<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Support;

use AalijDev\PrintFallback\DTO\PrintJobOptions;

final class PjlPayloadBuilder
{
    private const UEL = "\x1B%-12345X";

    public function buildHeader(PrintJobOptions $options): string
    {
        $safeJobName = $this->sanitizeJobName($options->jobName);
        $duplex = $options->duplex ? 'ON' : 'OFF';
        $renderMode = $options->colorMode === 'color' ? 'COLOR' : 'GRAYSCALE';
        $paper = strtoupper($options->media);

        $lines = [
            self::UEL . '@PJL',
            sprintf('@PJL JOB NAME="%s"', $safeJobName),
            sprintf('@PJL SET COPIES=%d', $options->copies),
            sprintf('@PJL SET DUPLEX=%s', $duplex),
            sprintf('@PJL SET RENDERMODE=%s', $renderMode),
            sprintf('@PJL SET PAPER=%s', $paper),
            '@PJL ENTER LANGUAGE=PDF',
        ];

        return implode("\r\n", $lines) . "\r\n";
    }

    public function buildFooter(): string
    {
        return self::UEL . "@PJL EOJ\r\n" . self::UEL;
    }

    private function sanitizeJobName(string $name): string
    {
        // Strip control characters, quotes, and newlines to prevent PJL command injection.
        $cleaned = preg_replace('/[^A-Za-z0-9._ -]/', '', $name) ?? 'PrintJob';
        $trimmed = trim($cleaned);

        return $trimmed !== '' ? $trimmed : 'PrintJob';
    }
}
