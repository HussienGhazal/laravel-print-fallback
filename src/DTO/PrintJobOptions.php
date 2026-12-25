<?php

declare(strict_types=1);

namespace AalijDev\PrintFallback\DTO;

use InvalidArgumentException;

final readonly class PrintJobOptions
{
    public const ALLOWED_COLOR_MODES = ['color', 'monochrome'];
    public const ALLOWED_MEDIA = ['A4', 'Letter', 'Legal', 'A5'];

    public function __construct(
        public int $copies = 1,
        public bool $duplex = false,
        public string $colorMode = 'monochrome',
        public string $media = 'A4',
        public bool $collate = true,
        public string $jobName = 'PrintJob',
    ) {
        if ($this->copies < 1 || $this->copies > 999) {
            throw new InvalidArgumentException('Copies must be between 1 and 999.');
        }

        if (!in_array($this->colorMode, self::ALLOWED_COLOR_MODES, true)) {
            throw new InvalidArgumentException(
                sprintf('Unsupported colorMode "%s". Allowed: %s.', $this->colorMode, implode(', ', self::ALLOWED_COLOR_MODES))
            );
        }

        if (!in_array($this->media, self::ALLOWED_MEDIA, true)) {
            throw new InvalidArgumentException(
                sprintf('Unsupported media "%s". Allowed: %s.', $this->media, implode(', ', self::ALLOWED_MEDIA))
            );
        }

        if ($this->jobName === '' || strlen($this->jobName) > 64) {
            throw new InvalidArgumentException('jobName must be between 1 and 64 characters.');
        }
    }
}
