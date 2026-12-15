<?php

namespace App\Services\FileConversion;

use DomainException;
use Illuminate\Http\UploadedFile;

class GdImageDriver implements ConversionDriver
{
    public function supports(array $conversion): bool
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $requiredTypes = match ($conversion['slug']) {
            'png-to-jpg' => ['png', 'jpeg'],
            'jpg-to-png' => ['jpeg', 'png'],
            default => [],
        };

        if ($requiredTypes === []) {
            return false;
        }
        if ($conversion['slug'] === 'jpg-to-png' && ! function_exists('exif_read_data')) {
            return false;
        }

        $types = imagetypes();

        return (! in_array('png', $requiredTypes, true) || (defined('IMG_PNG') && ($types & IMG_PNG) !== 0))
            && (! in_array('jpeg', $requiredTypes, true) || (defined('IMG_JPG') && ($types & IMG_JPG) !== 0));
    }

    public function convert(UploadedFile $file, array $conversion): FileConversionResult
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $conversion['input_extensions'], true)) {
            throw new DomainException('Choose a file with the expected .'.implode(' or .', $conversion['input_extensions']).' extension.');
        }

        $imageInfo = getimagesize($file->getRealPath());
        if ($imageInfo === false) {
            throw new DomainException('The uploaded file is not a valid image.');
        }
        $expectedType = $conversion['slug'] === 'png-to-jpg' ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
        if ($imageInfo[2] !== $expectedType) {
            throw new DomainException('The image content does not match the selected source format.');
        }
        if ($imageInfo[0] * $imageInfo[1] > config('file-converter.max_image_pixels')) {
            throw new DomainException('The image dimensions exceed the supported limit.');
        }

        $source = file_get_contents($file->getRealPath());
        if ($source === false) {
            throw new DomainException('The uploaded image could not be read.');
        }
        $image = @imagecreatefromstring($source);
        if ($image === false) {
            throw new DomainException('The image could not be decoded.');
        }
        if ($conversion['slug'] === 'jpg-to-png') {
            $image = $this->applyExifOrientation($image, $file->getRealPath());
        }

        $bufferLevel = ob_get_level();
        ob_start();
        try {
            if ($conversion['slug'] === 'png-to-jpg') {
                $flattened = imagecreatetruecolor(imagesx($image), imagesy($image));
                $white = imagecolorallocate($flattened, 255, 255, 255);
                imagefill($flattened, 0, 0, $white);
                imagecopy($flattened, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                $encoded = @imagejpeg($flattened, null, 88);
                imagedestroy($flattened);
                $mimeType = 'image/jpeg';
            } else {
                $encoded = @imagepng($image, null, 6);
                $mimeType = 'image/png';
            }

            $contents = ob_get_clean();
        } finally {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            imagedestroy($image);
        }

        if (! $encoded || $contents === '') {
            throw new DomainException('The image could not be converted.');
        }

        return new FileConversionResult($contents, $conversion['output_extension'], $mimeType);
    }

    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        $metadata = @exif_read_data($path, 'IFD0');
        $orientation = (int) ($metadata['Orientation'] ?? 1);
        $flip = match ($orientation) {
            2, 5, 7 => IMG_FLIP_HORIZONTAL,
            4 => IMG_FLIP_VERTICAL,
            default => null,
        };
        if ($flip !== null) {
            imageflip($image, $flip);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => null,
        };
        if ($angle !== null) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated === false) {
                throw new DomainException('The image orientation could not be applied.');
            }
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
