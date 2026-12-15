<?php

namespace App\Services\FileConversion;

use DomainException;
use Illuminate\Http\UploadedFile;

class FileConversionService
{
    private const DRIVERS = [
        'structured-data' => StructuredDataDriver::class,
        'gd-image' => GdImageDriver::class,
    ];

    public function categories(): array
    {
        return config('file-converter.categories', []);
    }

    public function activeConversions(): array
    {
        $active = [];
        foreach (config('file-converter.conversions', []) as $slug => $conversion) {
            $driverClass = self::DRIVERS[$conversion['driver']] ?? null;
            if ($driverClass === null) {
                continue;
            }

            $driver = app($driverClass);
            if ($driver->supports(['slug' => $slug] + $conversion)) {
                $active[$slug] = ['slug' => $slug] + $conversion;
            }
        }

        return $active;
    }

    public function pageSlugs(): array
    {
        return array_merge(array_keys($this->categories()), array_keys(config('file-converter.conversions', [])));
    }

    public function categoryConversions(string $category): array
    {
        return array_filter(
            $this->activeConversions(),
            fn ($conversion) => $conversion['category'] === $category,
        );
    }

    public function convert(string $slug, UploadedFile $file): FileConversionResult
    {
        $conversion = $this->activeConversions()[$slug] ?? null;
        if ($conversion === null) {
            throw new DomainException('This conversion is not available.');
        }
        if ($file->getSize() > config('file-converter.max_upload_kb') * 1024) {
            throw new DomainException('The file exceeds the supported upload size.');
        }

        $driverClass = self::DRIVERS[$conversion['driver']];

        return app($driverClass)->convert($file, $conversion);
    }
}
