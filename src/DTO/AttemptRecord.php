<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\DTO;

final readonly class AttemptRecord
{
    public function __construct(
        public string $driver,
        public bool $succeeded,
        public string $message,
        public float $durationMs,
    ) {
    }

    /**
     * @return array{driver: string, succeeded: bool, message: string, duration_ms: float}
     */
    public function toArray(): array
    {
        return [
            'driver' => $this->driver,
            'succeeded' => $this->succeeded,
            'message' => $this->message,
            'duration_ms' => round($this->durationMs, 2),
        ];
    }
}
