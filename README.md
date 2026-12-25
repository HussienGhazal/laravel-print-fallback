# laravel-print-fallback

A small, explicit print-routing library for PHP/Laravel web apps that need reliable PDF printing across LAN, on-prem Linux/CUPS, and cloud deployments.

Built by **Hussien Ghazal** ([Aalij.dev](https://aalij.dev)).

## The Problem

A web app rarely runs in just one environment:
- **On-prem LAN:** The server can reach a network printer on TCP port `9100` (if the printer supports PDF Direct / PostScript).
- **Local Linux host:** The server can submit jobs to the OS spooler via CUPS (`lp`).
- **Cloud hosting:** The server cannot see private office printers at all — so it must fall back cleanly to the client browser's print dialog without failing silently or leaking Blob URLs.

## Architecture

```text
PrintRouter::route($pdfPath, $options)
   │
   ├─ mode = "simulation"  ──▶ SimulationDriver (validates file + SHA-256, zero paper)
   │
   └─ mode = "auto"
         ├─ 1. RawTcp9100Driver  (LAN only: @PJL + PDF Direct, connect + I/O timeouts, writeAll loop)
         ├─ 2. CupsSpoolerDriver (LAN only: Symfony Process + explicit `--` before file path)
         └─ 3. Browser fallback  ──▶ PrintResult(ok: true, fallbackAction: "browser_iframe", attempts: [...])
                                           │
                                           ▼
                                  resources/js/printFallback.js
                                  (hidden same-origin <iframe> + Blob URL + URL.revokeObjectURL cleanup)
```

## Real-World Caveats

- **LAN / on-prem only for server drivers:** `RawTcp9100Driver` and `CupsSpoolerDriver` run server-side and cannot print directly from a public cloud server to a local office printer.
- **`@PJL` PDF Direct hardware requirement:** Sending raw PDF bytes wrapped in `@PJL` over TCP `9100` only works on printers that support PDF Direct or PostScript. Check your printer's manual before enabling `raw_tcp`.
- **Browser dialog fallback:** In cloud mode, browsers intentionally require their native print UI for security; `printPdfBlob()` keeps it clean by replacing stale iframes and revoking Blob object URLs on `afterprint`.

## Quick Start

### Standalone PHP

```php
use AalijDev\PrintFallback\Drivers\CupsSpoolerDriver;
use AalijDev\PrintFallback\Drivers\RawTcp9100Driver;
use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\PrintRouter;

$router = new PrintRouter(
    drivers: [
        new RawTcp9100Driver(host: '192.168.1.50', port: 9100, connectTimeout: 5.0, ioTimeout: 5),
        new CupsSpoolerDriver(printerName: 'office-laser', timeout: 15.0),
    ],
    mode: 'auto',
);

$result = $router->route('/path/to/report.pdf', new PrintJobOptions(
    copies: 2,
    duplex: true,
    colorMode: 'monochrome',
    media: 'A4',
    jobName: 'DailyReport',
));

if ($result->fallbackAction === 'browser_iframe') {
    // Return the PDF stream to the browser and call printPdfBlob(blob).
}
```

### Browser Fallback (ES Module)

```js
import { printPdfBlob } from './resources/js/printFallback.js';

const response = await fetch('/api/reports/latest.pdf');
const blob = await response.blob();
printPdfBlob(blob);
```

### Laravel Config

Publish `config/print-fallback.php` using the auto-discovered `PrintFallbackServiceProvider` and configure `PRINT_FALLBACK_MODE`, `PRINT_TCP_*`, and `PRINT_SPOOLER_*` in `.env`.

## Running Tests

### With Docker (under 2 minutes)

```bash
docker build -t laravel-print-fallback .
docker run --rm laravel-print-fallback
```

### Locally

```bash
composer install
./vendor/bin/phpunit
node --test tests/js/printFallback.test.mjs
```

## Design Trade-Offs

See [DECISIONS.md](./DECISIONS.md) for the short engineering decision log (why `stream_set_timeout` + `writeAll`, why `--` option terminator, why `PrintResult` returns a fallback directive instead of throwing, and why Simulation Mode exists).

## License

MIT — © 2026 Hussien Ghazal
