<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\DTO;

final readonly class PrintResult
{
    /**
     * @param list<AttemptRecord> $attempts
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public bool $ok,
        public string $driver,
        public string $message,
        public ?string $fallbackAction = null,
        public array $attempts = [],
        public array $meta = [],
    ) {
    }

    /**
     * @param list<AttemptRecord> $attempts
     */
    public function withAttempts(array $attempts): self
    {
        return new self(
            ok: $this->ok,
            driver: $this->driver,
            message: $this->message,
            fallbackAction: $this->fallbackAction,
            attempts: $attempts,
            meta: $this->meta,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ok' => $this->ok,
            'driver' => $this->driver,
            'message' => $this->message,
            'fallback_action' => $this->fallbackAction,
            'attempts' => array_map(static fn (AttemptRecord $a): array => $a->toArray(), $this->attempts),
            'meta' => $this->meta,
        ];
    }
}
