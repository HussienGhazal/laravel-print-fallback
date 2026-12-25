<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Tests;

use AalijDev\PrintFallback\Drivers\RawTcp9100Driver;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use PHPUnit\Framework\TestCase;

final class RawTcp9100DriverTest extends TestCase
{
    public function testStreamsPjlWrappedPdfToLocalTcpServer(): void
    {
        $errno = 0;
        $errstr = '';
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertNotFalse($server, "Failed to bind loopback TCP mock server: $errstr");

        $address = stream_socket_get_name($server, false);
        self::assertNotFalse($address);
        [$host, $portStr] = explode(':', $address);
        $port = (int) $portStr;

        $pdfFile = tempnam(sys_get_temp_dir(), 'print_test_');
        self::assertNotFalse($pdfFile);
        $pdfContent = "%PDF-1.4\n" . str_repeat('0123456789ABCDEF', 700) . "\n%%EOF\n";
        file_put_contents($pdfFile, $pdfContent);

        try {
            $driver = new RawTcp9100Driver(
                host: $host,
                port: $port,
                connectTimeout: 2.0,
                ioTimeout: 2,
                chunkBytes: 1024,
            );

            $result = $driver->print($pdfFile, new PrintJobOptions(copies: 2, jobName: 'LoopbackJob'));

            $conn = stream_socket_accept($server, 2);
            self::assertNotFalse($conn);
            stream_set_timeout($conn, 2);
            $received = stream_get_contents($conn);
            fclose($conn);

            self::assertTrue($result->ok, $result->message);
            self::assertSame('raw_tcp', $result->driver);
            self::assertNotFalse($received);
            self::assertStringContainsString('@PJL JOB NAME="LoopbackJob"', $received);
            self::assertStringContainsString('@PJL SET COPIES=2', $received);
            self::assertStringContainsString($pdfContent, $received);
            self::assertStringContainsString('@PJL EOJ', $received);
            self::assertSame(strlen($received), $result->meta['bytes_sent']);
        } finally {
            fclose($server);
            @unlink($pdfFile);
        }
    }

    public function testReturnsFailureForMissingPdf(): void
    {
        $driver = new RawTcp9100Driver(host: '127.0.0.1', port: 9100);
        $result = $driver->print('/tmp/does-not-exist-print-fallback.pdf', new PrintJobOptions());

        self::assertFalse($result->ok);
        self::assertSame('raw_tcp', $result->driver);
        self::assertStringContainsString('missing or unreadable', $result->message);
    }

    public function testReturnsFailureOnUnreachablePort(): void
    {
        // Bind and immediately close to guarantee an unused loopback port.
        $temp = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertNotFalse($temp);
        $addr = stream_socket_get_name($temp, false);
        self::assertNotFalse($addr);
        fclose($temp);
        [$host, $portStr] = explode(':', $addr);

        $pdfFile = tempnam(sys_get_temp_dir(), 'print_unreach_');
        self::assertNotFalse($pdfFile);
        file_put_contents($pdfFile, '%PDF-1.4 test');

        try {
            $driver = new RawTcp9100Driver(host: $host, port: (int) $portStr, connectTimeout: 1.0, ioTimeout: 1);
            $result = $driver->print($pdfFile, new PrintJobOptions());

            self::assertFalse($result->ok);
            self::assertStringContainsString('TCP connect failed', $result->message);
        } finally {
            @unlink($pdfFile);
        }
    }
}
