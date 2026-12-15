<?php

namespace App\Services\FileConversion;

use Illuminate\Http\UploadedFile;

interface ConversionDriver
{
    public function supports(array $conversion): bool;

    public function convert(UploadedFile $file, array $conversion): FileConversionResult;
}
