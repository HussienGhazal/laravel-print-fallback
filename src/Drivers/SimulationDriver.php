<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Drivers;

use AalijDev\PrintFallback\Contracts\PrintDriverInterface;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;

/**
 * Validates the job pipeline without sending bytes to hardware or wasting paper.
 */
final class SimulationDriver implements PrintDriverInterface
{
    public function name(): string
    {
        return 'simulation';
    }

    public function print(string $pdfPath, PrintJobOptions $options): PrintResult
    {
        if (!is_file($pdfPath) || !is_readable($pdfPath)) {
            return new PrintResult(false, $this->name(), sprintf('PDF file is missing or unreadable: %s', $pdfPath));
        }

        $size = filesize($pdfPath);
        $hash = hash_file('sha256', $pdfPath);

        if ($size === false || $hash === false) {
            return new PrintResult(false, $this->name(), 'Failed to inspect PDF file for simulation.');
        }

        return new PrintResult(
            ok: true,
            driver: $this->name(),
            message: sprintf('Simulated print job "%s" (%d copies, %s, %d bytes).', $options->jobName, $options->copies, $options->media, $size),
            meta: [
                'bytes' => $size,
                'sha256' => $hash,
                'copies' => $options->copies,
                'duplex' => $options->duplex,
                'color_mode' => $options->colorMode,
                'media' => $options->media,
                'collate' => $options->collate,
            ],
        );
    }
}
