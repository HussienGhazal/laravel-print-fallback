<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback;

use AalijDev\PrintFallback\Contracts\PrintDriverInterface;
use AalijDev\PrintFallback\DTO\AttemptRecord;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;
use AalijDev\PrintFallback\Drivers\SimulationDriver;

/**
 * Routes print jobs through enabled server-side drivers in order, returning
 * a structured "browser_iframe" fallback directive when LAN drivers fail.
 */
final class PrintRouter
{
    /**
     * @param list<PrintDriverInterface> $drivers Ordered LAN drivers (e.g., RAW TCP 9100 -> CUPS lp).
     */
    public function __construct(
        private readonly array $drivers = [],
        private readonly string $mode = 'auto',
        private readonly PrintDriverInterface $simulationDriver = new SimulationDriver(),
    ) {
    }

    public function route(string $pdfPath, PrintJobOptions $options = new PrintJobOptions()): PrintResult
    {
        if ($this->mode === 'simulation') {
            $start = hrtime(true);
            $result = $this->simulationDriver->print($pdfPath, $options);
            $durationMs = (hrtime(true) - $start) / 1_000_000;

            return $result->withAttempts([
                new AttemptRecord($result->driver, $result->ok, $result->message, $durationMs),
            ]);
        }

        $candidates = $this->selectCandidates();
        $attempts = [];

        foreach ($candidates as $driver) {
            $start = hrtime(true);
            $result = $driver->print($pdfPath, $options);
            $durationMs = (hrtime(true) - $start) / 1_000_000;

            $attempts[] = new AttemptRecord($driver->name(), $result->ok, $result->message, $durationMs);

            if ($result->ok) {
                return $result->withAttempts($attempts);
            }
        }

        $reason = $attempts === []
            ? 'No server-side LAN drivers configured; falling back to client-side browser print dialog.'
            : 'All configured server-side LAN drivers failed; falling back to client-side browser print dialog.';

        return new PrintResult(
            ok: true,
            driver: 'browser_fallback',
            message: $reason,
            fallbackAction: 'browser_iframe',
            attempts: $attempts,
        );
    }

    /**
     * @return list<PrintDriverInterface>
     */
    private function selectCandidates(): array
    {
        if ($this->mode === 'auto') {
            return $this->drivers;
        }

        return array_values(
            array_filter(
                $this->drivers,
                fn (PrintDriverInterface $driver): bool => $driver->name() === $this->mode,
            )
        );
    }
}
