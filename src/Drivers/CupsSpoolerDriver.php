<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Drivers;

use AalijDev\PrintFallback\Contracts\PrintDriverInterface;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Submits print jobs to the local OS spooler via CUPS `lp`.
 *
 * Scope caveat: LAN / on-prem only. Uses explicit argument arrays and `--`
 * before the file path so filenames starting with `-` are never parsed as flags.
 */
final class CupsSpoolerDriver implements PrintDriverInterface
{
    public function __construct(
        private readonly string $printerName = '',
        private readonly float $timeout = 15.0,
        private readonly string $binary = 'lp',
    ) {
    }

    public function name(): string
    {
        return 'cups_spooler';
    }

    /**
     * @return list<string>
     */
    public function buildCommand(string $pdfPath, PrintJobOptions $options): array
    {
        $command = [$this->binary];

        if ($this->printerName !== '') {
            $command[] = '-d';
            $command[] = $this->printerName;
        }

        $command[] = '-n';
        $command[] = (string) $options->copies;
        $command[] = '-t';
        $command[] = $options->jobName;

        $command[] = '-o';
        $command[] = 'media=' . $options->media;

        $command[] = '-o';
        $command[] = $options->duplex ? 'sides=two-sided-long-edge' : 'sides=one-sided';

        $command[] = '-o';
        $command[] = $options->colorMode === 'color' ? 'print-color-mode=color' : 'print-color-mode=monochrome';

        $command[] = '-o';
        $command[] = $options->collate ? 'Collate=True' : 'Collate=False';

        // End-of-options terminator guards against filenames starting with `-`.
        $command[] = '--';
        $command[] = $pdfPath;

        return $command;
    }

    public function print(string $pdfPath, PrintJobOptions $options): PrintResult
    {
        if (!is_file($pdfPath) || !is_readable($pdfPath)) {
            return new PrintResult(false, $this->name(), sprintf('PDF file is missing or unreadable: %s', $pdfPath));
        }

        $command = $this->buildCommand($pdfPath, $options);
        $process = new Process($command);
        $process->setTimeout($this->timeout);

        try {
            $process->mustRun();

            return new PrintResult(
                ok: true,
                driver: $this->name(),
                message: trim($process->getOutput()) !== '' ? trim($process->getOutput()) : 'Submitted job to CUPS spooler.',
                meta: [
                    'printer' => $this->printerName !== '' ? $this->printerName : 'default',
                ],
            );
        } catch (ProcessTimedOutException) {
            return new PrintResult(
                false,
                $this->name(),
                sprintf('OS spooler command timed out after %.1fs.', $this->timeout),
            );
        } catch (ProcessFailedException $e) {
            $stderr = trim($e->getProcess()->getErrorOutput());

            return new PrintResult(
                false,
                $this->name(),
                $stderr !== '' ? sprintf('OS spooler failed: %s', $stderr) : 'OS spooler exited with a non-zero code.',
            );
        } catch (\Throwable $e) {
            return new PrintResult(false, $this->name(), sprintf('OS spooler error: %s', $e->getMessage()));
        }
    }
}
