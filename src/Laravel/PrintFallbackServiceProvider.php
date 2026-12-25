<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Laravel;

use AalijDev\PrintFallback\Drivers\CupsSpoolerDriver;
use AalijDev\PrintFallback\Drivers\RawTcp9100Driver;
use AalijDev\PrintFallback\Drivers\SimulationDriver;
use AalijDev\PrintFallback\PrintRouter;
use Illuminate\Support\ServiceProvider;

/**
 * Optional Laravel service provider for binding PrintRouter from config/print-fallback.php.
 * The package classes work standalone without Laravel installed.
 */
class PrintFallbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/print-fallback.php', 'print-fallback');

        $this->app->singleton(PrintRouter::class, static function ($app): PrintRouter {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('print-fallback', []);
            $drivers = [];

            $tcp = $config['tcp'] ?? [];
            if (!empty($tcp['enabled']) && !empty($tcp['host'])) {
                $drivers[] = new RawTcp9100Driver(
                    host: (string) $tcp['host'],
                    port: (int) ($tcp['port'] ?? 9100),
                    connectTimeout: (float) ($tcp['connect_timeout'] ?? 5.0),
                    ioTimeout: (int) ($tcp['io_timeout'] ?? 5),
                    chunkBytes: (int) ($tcp['chunk_bytes'] ?? 8192),
                );
            }

            $spooler = $config['spooler'] ?? [];
            if (!empty($spooler['enabled'])) {
                $drivers[] = new CupsSpoolerDriver(
                    printerName: (string) ($spooler['printer'] ?? ''),
                    timeout: (float) ($spooler['timeout'] ?? 15.0),
                    binary: (string) ($spooler['binary'] ?? 'lp'),
                );
            }

            return new PrintRouter(
                drivers: $drivers,
                mode: (string) ($config['mode'] ?? 'auto'),
                simulationDriver: new SimulationDriver(),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/print-fallback.php' => config_path('print-fallback.php'),
            ], 'print-fallback-config');
        }
    }
}
