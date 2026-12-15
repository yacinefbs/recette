<?php

namespace App\Services\FileConversion;

final readonly class FileConversionResult
{
    public function __construct(
        public string $contents,
        public string $extension,
        public string $mimeType,
    ) {}
}
