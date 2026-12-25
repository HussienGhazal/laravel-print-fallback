<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Drivers;

use AalijDev\PrintFallback\Contracts\PrintDriverInterface;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;
use AalijDev\PrintFallback\Support\PjlPayloadBuilder;
use RuntimeException;

/**
 * Streams a PDF wrapped in @PJL directives directly to TCP port 9100.
 *
 * Scope caveat: LAN / on-prem only. Cloud servers cannot reach private office printers.
 * Hardware caveat: target printer must support PDF Direct or PostScript over RAW TCP 9100.
 */
final class RawTcp9100Driver implements PrintDriverInterface
{
    public function __construct(
        private readonly string $host,
        private readonly int $port = 9100,
        private readonly float $connectTimeout = 5.0,
        private readonly int $ioTimeout = 5,
        private readonly int $chunkBytes = 8192,
        private readonly PjlPayloadBuilder $pjlBuilder = new PjlPayloadBuilder(),
    ) {
    }

    public function name(): string
    {
        return 'raw_tcp';
    }

    public function print(string $pdfPath, PrintJobOptions $options): PrintResult
    {
        if ($this->host === '') {
            return new PrintResult(false, $this->name(), 'Printer host is not configured.');
        }

        if (!is_file($pdfPath) || !is_readable($pdfPath)) {
            return new PrintResult(false, $this->name(), sprintf('PDF file is missing or unreadable: %s', $pdfPath));
        }

        $errno = 0;
        $errstr = '';
        $stream = @fsockopen($this->host, $this->port, $errno, $errstr, $this->connectTimeout);

        if ($stream === false) {
            return new PrintResult(
                false,
                $this->name(),
                sprintf('TCP connect failed (%s:%d): [%d] %s', $this->host, $this->port, $errno, $errstr),
            );
        }

        try {
            // fsockopen timeout only covers connection establishment, not read/write I/O.
            if (!stream_set_timeout($stream, $this->ioTimeout)) {
                return new PrintResult(false, $this->name(), 'Failed to apply stream I/O timeout.');
            }

            $file = @fopen($pdfPath, 'rb');
            if ($file === false) {
                return new PrintResult(false, $this->name(), sprintf('Unable to open PDF for streaming: %s', $pdfPath));
            }

            try {
                $bytesSent = 0;
                $bytesSent += $this->writeAll($stream, $this->pjlBuilder->buildHeader($options));

                while (!feof($file)) {
                    $chunk = fread($file, $this->chunkBytes);
                    if ($chunk === false) {
                        throw new RuntimeException('Failed reading chunk from PDF file.');
                    }
                    if ($chunk !== '') {
                        $bytesSent += $this->writeAll($stream, $chunk);
                    }
                }

                $bytesSent += $this->writeAll($stream, $this->pjlBuilder->buildFooter());
                fflush($stream);

                return new PrintResult(
                    ok: true,
                    driver: $this->name(),
                    message: sprintf('Streamed %d bytes to %s:%d.', $bytesSent, $this->host, $this->port),
                    meta: [
                        'host' => $this->host,
                        'port' => $this->port,
                        'bytes_sent' => $bytesSent,
                    ],
                );
            } finally {
                fclose($file);
            }
        } catch (RuntimeException $e) {
            return new PrintResult(false, $this->name(), $e->getMessage());
        } finally {
            fclose($stream);
        }
    }

    /**
     * Handles partial writes and socket write timeouts reliably.
     *
     * @param resource $stream
     */
    private function writeAll($stream, string $payload): int
    {
        $length = strlen($payload);
        $writtenTotal = 0;

        while ($writtenTotal < $length) {
            $slice = $writtenTotal === 0 ? $payload : substr($payload, $writtenTotal);
            $written = @fwrite($stream, $slice);

            $meta = stream_get_meta_data($stream);
            if ($meta['timed_out']) {
                throw new RuntimeException(sprintf('Socket write timed out after %ds.', $this->ioTimeout));
            }

            if ($written === false || $written === 0) {
                throw new RuntimeException(
                    sprintf('Socket write failed after %d/%d bytes.', $writtenTotal, $length)
                );
            }

            $writtenTotal += $written;
        }

        return $writtenTotal;
    }
}
