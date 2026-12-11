<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Slike usluga: pre cuvanja se ispravlja okretanje sa telefona (EXIF), duza strana se smanjuje
// (manje slike se ne povecavaju) i cuva se kao WebP (ili JPG ako server nema WebP).
// Novi fajl nema EXIF podatke, pa ni GPS lokaciju gde je slika napravljena.
class ImageOptimizer
{
    private const WEBP_QUALITY = 82;
    private const JPEG_QUALITY = 85;

    // GD drzi sliku u memoriji (oko 4-5 bajtova po pikselu), pa racunamo sa 5 i rezervom
    private const BYTES_PER_PIXEL = 5;
    private const MEMORY_RESERVE = 32 * 1024 * 1024;

    // Vraca putanju na "public" disku, npr. services/Ab3...x9.webp
    public function storeServiceImage(UploadedFile $file): string
    {
        return $this->storeFromPath((string) $file->getRealPath(), 'services');
    }

    public function storeFromPath(string $sourcePath, string $directory): string
    {
        [$bytes, $extension] = $this->optimize($sourcePath);

        $path = $directory . '/' . Str::random(40) . '.' . $extension;

        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    // Da li slika vec zadovoljava pravila (WebP ili JPG koji je vec dovoljno mali)
    public function isOptimized(string $sourcePath): bool
    {
        $info = @getimagesize($sourcePath);

        if ($info === false) {
            return false;
        }

        $isSmallEnough = max($info[0], $info[1]) <= $this->maxEdge();

        return $isSmallEnough && $info[2] === $this->outputType();
    }

    // Vraca [bajtovi, ekstenzija]
    private function optimize(string $sourcePath): array
    {
        $info = @getimagesize($sourcePath);

        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw $this->invalid(__('messages.service_image_invalid'));
        }

        [$width, $height, $type] = $info;

        if ($width * $height > $this->maxMegapixels() * 1000000) {
            throw $this->invalid(__('messages.service_image_too_large'));
        }

        $this->ensureMemory($width, $height);

        $source = $this->load($sourcePath, $type);

        if ($source === false) {
            throw $this->invalid(__('messages.service_image_invalid'));
        }

        // Prvo smanjenje, pa okretanje: okrece se mala slika, sto trazi mnogo manje memorije
        $image = $this->resize($source);
        unset($source);

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->applyOrientation($image, $this->jpegOrientation($sourcePath));
        }

        return $this->encode($image);
    }

    private function load(string $path, int $type): \GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private function resize(\GdImage $source): \GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $this->maxEdge() / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);

        // Providni delovi (PNG, WebP) ostaju providni
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));

        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $target;
    }

    // Telefon cesto ne okrece piksele nego samo upise oznaku (EXIF Orientation)
    private function applyOrientation(\GdImage $image, int $orientation): \GdImage
    {
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);

        switch ($orientation) {
            case 2:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $image = imagerotate($image, 180, $transparent);
                break;
            case 4:
                imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5:
                $image = imagerotate($image, -90, $transparent);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 6:
                $image = imagerotate($image, -90, $transparent);
                break;
            case 7:
                $image = imagerotate($image, 90, $transparent);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 8:
                $image = imagerotate($image, 90, $transparent);
                break;
        }

        return $image;
    }

    // Cita EXIF Orientation iz JPEG-a bez PHP dodatka "exif" (nema ga na svakom hostingu)
    private function jpegOrientation(string $path): int
    {
        $data = @file_get_contents($path, false, null, 0, 256 * 1024);

        if (!is_string($data) || !str_starts_with($data, "\xFF\xD8")) {
            return 1;
        }

        $offset = 2;
        $length = strlen($data);

        while ($offset + 4 <= $length) {
            if ($data[$offset] !== "\xFF") {
                return 1;
            }

            $marker = ord($data[$offset + 1]);

            // Bajt za popunu izmedju segmenata
            if ($marker === 0xFF) {
                $offset++;
                continue;
            }

            // Pocetak slike ili kraj fajla: EXIF dolazi pre toga
            if ($marker === 0xDA || $marker === 0xD9) {
                return 1;
            }

            $segmentLength = unpack('n', substr($data, $offset + 2, 2))[1];

            if ($marker === 0xE1 && substr($data, $offset + 4, 6) === "Exif\0\0") {
                return $this->tiffOrientation(substr($data, $offset + 10, max(0, $segmentLength - 8)));
            }

            $offset += 2 + $segmentLength;
        }

        return 1;
    }

    private function tiffOrientation(string $tiff): int
    {
        if (strlen($tiff) < 8) {
            return 1;
        }

        $byteOrder = substr($tiff, 0, 2);

        if ($byteOrder === 'II') {
            [$short, $long] = ['v', 'V'];
        } elseif ($byteOrder === 'MM') {
            [$short, $long] = ['n', 'N'];
        } else {
            return 1;
        }

        $ifdOffset = unpack($long, substr($tiff, 4, 4))[1];

        if ($ifdOffset + 2 > strlen($tiff)) {
            return 1;
        }

        $entryCount = unpack($short, substr($tiff, $ifdOffset, 2))[1];

        for ($i = 0; $i < $entryCount; $i++) {
            $entry = $ifdOffset + 2 + $i * 12;

            if ($entry + 12 > strlen($tiff)) {
                return 1;
            }

            if (unpack($short, substr($tiff, $entry, 2))[1] === 0x0112) {
                $value = unpack($short, substr($tiff, $entry + 8, 2))[1];

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private function encode(\GdImage $image): array
    {
        ob_start();

        if ($this->outputType() === IMAGETYPE_WEBP) {
            imagewebp($image, null, self::WEBP_QUALITY);
            $extension = 'webp';
        } else {
            // JPG nema providnost: providni delovi postaju beli
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagejpeg($flat, null, self::JPEG_QUALITY);
            $extension = 'jpg';
        }

        return [(string) ob_get_clean(), $extension];
    }

    private function outputType(): int
    {
        $hasWebp = function_exists('imagewebp') && !empty(gd_info()['WebP Support']);

        return $hasWebp ? IMAGETYPE_WEBP : IMAGETYPE_JPEG;
    }

    // Velika slika sa telefona trazi dosta memorije: ako je limit mali, pokusa se podizanje,
    // a ako ni to ne ide, admin dobija jasnu poruku umesto pada stranice
    private function ensureMemory(int $width, int $height): void
    {
        $limit = $this->toBytes((string) ini_get('memory_limit'));

        if ($limit < 0) {
            return;
        }

        $edge = $this->maxEdge();
        $needed = $width * $height * self::BYTES_PER_PIXEL
            + $edge * $edge * self::BYTES_PER_PIXEL * 2
            + self::MEMORY_RESERVE;
        $required = memory_get_usage(true) + $needed;

        if ($required <= $limit) {
            return;
        }

        @ini_set('memory_limit', (string) $required);

        if ($this->toBytes((string) ini_get('memory_limit')) < $required) {
            throw $this->invalid(__('messages.service_image_too_large'));
        }
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function maxEdge(): int
    {
        return (int) config('salon.image_max_edge', 1600);
    }

    private function maxMegapixels(): int
    {
        return (int) config('salon.image_max_megapixels', 50);
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['image' => $message]);
    }
}
