<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Routing Mode
    |--------------------------------------------------------------------------
    | Supported: "auto", "simulation", "raw_tcp", "cups_spooler"
    |
    | "auto" attempts enabled LAN drivers in order and returns a
    | "browser_iframe" fallback instruction when no LAN driver succeeds.
    */
    'mode' => env('PRINT_FALLBACK_MODE', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | RAW TCP 9100 (@PJL) Driver — LAN / On-Prem Only
    |--------------------------------------------------------------------------
    | Requires a printer that supports PDF Direct or PostScript over port 9100.
    */
    'tcp' => [
        'enabled' => (bool) env('PRINT_TCP_ENABLED', false),
        'host' => env('PRINT_TCP_HOST', ''),
        'port' => (int) env('PRINT_TCP_PORT', 9100),
        'connect_timeout' => (float) env('PRINT_TCP_CONNECT_TIMEOUT', 5.0),
        'io_timeout' => (int) env('PRINT_TCP_IO_TIMEOUT', 5),
        'chunk_bytes' => 8192,
    ],

    /*
    |--------------------------------------------------------------------------
    | OS Spooler (CUPS `lp`) Driver — LAN / On-Prem Only
    |--------------------------------------------------------------------------
    */
    'spooler' => [
        'enabled' => (bool) env('PRINT_SPOOLER_ENABLED', false),
        'printer' => env('PRINT_SPOOLER_PRINTER', ''),
        'timeout' => (float) env('PRINT_SPOOLER_TIMEOUT', 15.0),
        'binary' => env('PRINT_SPOOLER_BINARY', 'lp'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Simulation Mode
    |--------------------------------------------------------------------------
    */
    'simulation' => [
        'enabled' => (bool) env('PRINT_SIMULATION_ENABLED', true),
    ],
];
