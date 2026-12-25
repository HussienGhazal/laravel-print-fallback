<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\Contracts;

use AalijDev\PrintFallback\DTO\PrintJobOptions;
use AalijDev\PrintFallback\DTO\PrintResult;

interface PrintDriverInterface
{
    public function name(): string;

    public function print(string $pdfPath, PrintJobOptions $options): PrintResult;
}
