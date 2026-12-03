<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Versi kecil (WebP) dari gambar upload agar halaman tidak mengunduh file asli yang besar.
 *
 * Untuk "berita/abc.jpg" dibuat "variants/berita/abc-480.webp", "-960.webp", dan "-1600.webp" (hanya lebar
 * yang lebih kecil dari aslinya). File asli tidak diubah. Bila server tidak mendukung WebP, dipakai JPEG.
 */
class ImageVariants
{
    /** @var array<int, int> */
    public const WIDTHS = [480, 960, 1600];

    public const DIRECTORY = 'variants';

    /** Batas ukuran upload gambar di CMS (KB); file dikompres setelah masuk. */
    public const MAX_UPLOAD_KB = 10240;

    /** Sisi terpanjang maksimal file asli setelah upload (cukup untuk layar besar dan cetak sederhana). */
    public const MAX_ORIGINAL = 2400;

    /** File asli di atas ukuran ini ditulis ulang dengan kompresi. */
    public const COMPRESS_ABOVE_BYTES = 500 * 1024;

    /** Lebar JPEG untuk pratinjau tautan (og:image); WhatsApp/Facebook menyarankan ±1200 px. */
    public const SHARE_WIDTH = 1200;

    private const SOURCE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** Batas piksel agar GD tidak kehabisan memori di shared hosting (± 40 MP). */
    private const MAX_PIXELS = 40_000_000;

    /** @var array<string, array<int, string>> */
    private static array $existing = [];

    public static function isSupportedSource(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::SOURCE_EXTENSIONS, true)
            && ! str_starts_with($path, self::DIRECTORY.'/')
            && ! str_starts_with($path, 'livewire-tmp/');
    }

    public static function extension(): string
    {
        return function_exists('imagewebp') ? 'webp' : 'jpg';
    }

    public static function variantPath(string $path, int $width): string
    {
        $info = pathinfo($path);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return self::DIRECTORY.'/'.$directory.$info['filename'].'-'.$width.'.'.self::extension();
    }

    /**
     * Varian yang sudah ada untuk sebuah gambar, [lebar => path].
     *
     * @return array<int, string>
     */
    public static function existing(?string $path): array
    {
        if (blank($path) || str_starts_with($path, 'http') || str_starts_with($path, '/') || ! self::isSupportedSource($path)) {
            return [];
        }

        return self::$existing[$path] ??= collect(self::WIDTHS)
            ->mapWithKeys(fn (int $width) => [$width => self::variantPath($path, $width)])
            ->filter(fn (string $variant) => Storage::disk('public')->exists($variant))
            ->all();
    }

    /** Nilai srcset dari varian yang tersedia, atau null bila belum ada. */
    public static function srcset(?string $path): ?string
    {
        $variants = self::existing($path);

        return $variants === [] ? null : collect($variants)
            ->map(fn (string $variant, int $width) => Storage::disk('public')->url($variant).' '.$width.'w')
            ->implode(', ');
    }

    /** URL varian terbesar yang tidak melebihi lebar yang diminta (atau yang terkecil); null bila belum ada varian. */
    public static function url(?string $path, int $maxWidth): ?string
    {
        $variants = self::existing($path);
        if ($variants === []) {
            return null;
        }

        $fitting = array_filter($variants, fn (int $width) => $width <= $maxWidth, ARRAY_FILTER_USE_KEY);
        $variant = $fitting === [] ? reset($variants) : end($fitting);

        return Storage::disk('public')->url($variant);
    }

    /**
     * Buat varian yang belum ada. Mengembalikan jumlah file yang dibuat; gagal tidak pernah melempar error
     * (upload tetap tersimpan, halaman memakai file asli).
     */
    public static function generate(string $path): int
    {
        if (! self::isSupportedSource($path)) {
            return 0;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return 0;
        }

        try {
            // [path tujuan => [lebar, format]]: varian WebP sesuai kebutuhan + satu JPEG untuk pratinjau tautan.
            $jobs = collect(self::neededWidths($disk->path($path)))
                ->mapWithKeys(fn (int $width) => [self::variantPath($path, $width) => [$width, self::extension()]])
                ->put(self::sharePath($path), [self::SHARE_WIDTH, 'jpg'])
                ->reject(fn (array $job, string $destination) => $disk->exists($destination))
                ->all();
            if ($jobs === [] || self::neededWidths($disk->path($path)) === []) {
                return 0;
            }

            if (self::memoryLimitBytes() < 512 * 1024 * 1024) {
                @ini_set('memory_limit', '512M');
            }
            $source = self::load($disk->path($path));
            if ($source === null) {
                return 0;
            }

            $created = 0;
            $sourceWidth = imagesx($source);
            foreach ($jobs as $relative => [$width, $format]) {
                $target = min($width, $sourceWidth);
                $resized = imagescale($source, $target, (int) round(imagesy($source) * $target / $sourceWidth), IMG_BICUBIC);
                if ($resized === false) {
                    continue;
                }

                if ($format === 'jpg') {
                    // JPEG tidak punya transparansi: latar putih agar logo/PNG transparan tidak menjadi hitam.
                    $flattened = imagecreatetruecolor(imagesx($resized), imagesy($resized));
                    imagefill($flattened, 0, 0, imagecolorallocate($flattened, 255, 255, 255));
                    imagecopy($flattened, $resized, 0, 0, 0, 0, imagesx($resized), imagesy($resized));
                    imagedestroy($resized);
                    $resized = $flattened;
                } else {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                }

                $destination = $disk->path($relative);
                if (! is_dir(dirname($destination))) {
                    mkdir(dirname($destination), 0755, true);
                }
                $saved = $format === 'webp' ? imagewebp($resized, $destination, 78) : imagejpeg($resized, $destination, 80);
                imagedestroy($resized);
                $created += $saved ? 1 : 0;
            }
            imagedestroy($source);
            unset(self::$existing[$path]);

            return $created;
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /**
     * Kompres file asli hasil upload (CMS menerima gambar hingga 10 MB):
     * - sisi terpanjang maksimal MAX_ORIGINAL px;
     * - file di atas COMPRESS_ABOVE_BYTES ditulis ulang (JPEG/WebP kualitas 82, PNG kompresi maksimal);
     * - PNG tanpa transparansi (foto/screenshot) menjadi JPEG, biasanya 5-10x lebih kecil;
     * - foto JPEG yang diputar lewat EXIF ditulis ulang tegak; data EXIF (termasuk lokasi GPS) ikut terbuang.
     * Hasil yang tidak lebih kecil dibuang (file asli dipakai). GIF (bisa animasi) dibiarkan.
     * Mengembalikan path akhir, yang berbeda dari $path bila format berubah.
     */
    public static function optimizeOriginal(string $path): string
    {
        $disk = Storage::disk('public');
        if (! self::isSupportedSource($path) || ! $disk->exists($path)) {
            return $path;
        }

        $file = $disk->path($path);
        $info = @getimagesize($file);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return $path;
        }
        $originalBytes = (int) filesize($file);
        $rotated = $info[2] === IMAGETYPE_JPEG && self::exifOrientation($file) !== 1;
        $tooLarge = max($info[0], $info[1]) > self::MAX_ORIGINAL;
        if (! $tooLarge && ! $rotated && $originalBytes <= self::COMPRESS_ABOVE_BYTES) {
            return $path;
        }

        try {
            if (self::memoryLimitBytes() < 512 * 1024 * 1024) {
                @ini_set('memory_limit', '512M');
            }
            $image = self::load($file);
            if ($image === null) {
                return $path;
            }

            $scale = min(1, self::MAX_ORIGINAL / max(imagesx($image), imagesy($image)));
            if ($scale < 1) {
                $resized = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale), IMG_BICUBIC);
                imagedestroy($image);
                if ($resized === false) {
                    return $path;
                }
                $image = $resized;
            }

            $format = match ($info[2]) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_WEBP => 'webp',
                default => self::hasTransparency($image) ? 'png' : 'jpg',
            };
            $target = $path;
            if ($format === 'jpg' && $info[2] !== IMAGETYPE_JPEG) {
                $target = self::availablePath(preg_replace('/\.[^.\/]+$/', '.jpg', $path));
            }

            $temporary = $file.'.tmp';
            if ($format === 'png') {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $saved = imagepng($image, $temporary, 9);
            } else {
                $saved = $format === 'webp' ? imagewebp($image, $temporary, 82) : imagejpeg($image, $temporary, 82);
            }
            imagedestroy($image);

            $mustRewrite = $tooLarge || $rotated;
            if (! $saved || (! $mustRewrite && filesize($temporary) >= $originalBytes)) {
                @unlink($temporary);

                return $path;
            }

            if (! rename($temporary, $disk->path($target))) {
                @unlink($temporary);

                return $path;
            }
            if ($target !== $path) {
                $disk->delete($path);
            }

            return $target;
        } catch (Throwable $e) {
            report($e);

            return $path;
        }
    }

    /**
     * Kompres file asli lalu buat variannya; dipanggil setelah upload gambar di CMS.
     * Mengembalikan path akhir yang disimpan ke database.
     */
    public static function processUpload(string $path): string
    {
        $path = self::optimizeOriginal($path);
        self::generate($path);

        return $path;
    }

    /** Ada piksel transparan? Diperiksa per sampel (±400 titik per sisi) agar cepat untuk gambar besar. */
    private static function hasTransparency(GdImage $image): bool
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $step = max(1, intdiv(max($width, $height), 400));
        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Path yang belum dipakai: "a.jpg", lalu "a-1.jpg", "a-2.jpg", ... */
    private static function availablePath(string $path): string
    {
        $disk = Storage::disk('public');
        $candidate = $path;
        for ($n = 1; $disk->exists($candidate); $n++) {
            $candidate = preg_replace('/(\.[^.\/]+)$/', '-'.$n.'$1', $path);
        }

        return $candidate;
    }

    /** Hapus file upload beserta semua variannya. */
    public static function deleteWithOriginal(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk('public')->delete([$path, self::sharePath($path), ...array_map(fn (int $width) => self::variantPath($path, $width), self::WIDTHS)]);
        unset(self::$existing[$path]);
    }

    public static function sharePath(string $path): string
    {
        $info = pathinfo($path);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return self::DIRECTORY.'/'.$directory.$info['filename'].'-share.jpg';
    }

    /**
     * URL absolut gambar untuk pratinjau tautan (og:image): JPEG 1200 px yang didukung WhatsApp/Facebook,
     * atau file asli bila versi itu belum dibuat; null untuk path kosong/eksternal.
     */
    public static function shareUrl(?string $path): ?string
    {
        if (blank($path) || str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return null;
        }

        $disk = Storage::disk('public');
        if (self::isSupportedSource($path) && $disk->exists(self::sharePath($path))) {
            return $disk->url(self::sharePath($path));
        }

        return $disk->exists($path) ? $disk->url($path) : null;
    }

    /** Hapus varian yang file aslinya sudah tidak ada. Mengembalikan jumlah file yang dihapus. */
    public static function pruneOrphans(): int
    {
        $disk = Storage::disk('public');
        $originals = collect($disk->allFiles())
            ->reject(fn (string $file) => str_starts_with($file, self::DIRECTORY.'/'))
            ->map(fn (string $file) => preg_replace('/\.[^.\/]+$/', '', $file))
            ->flip();

        $removed = 0;
        foreach ($disk->allFiles(self::DIRECTORY) as $variant) {
            $original = preg_replace('#^'.self::DIRECTORY.'/(.*)-(\d+|share)\.[a-z]+$#', '$1', $variant);
            if (! $originals->has($original)) {
                $disk->delete($variant);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Lebar varian yang perlu ada: semua yang lebih kecil dari gambar asli, dan minimal satu (yang terkecil)
     * agar gambar kecil pun dapat versi WebP. Dibaca dari header file, tanpa memuat seluruh gambar.
     *
     * @return array<int, int>
     */
    private static function neededWidths(string $file): array
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return [];
        }
        $width = (int) ($info[2] === IMAGETYPE_JPEG && in_array(self::exifOrientation($file), [6, 8], true) ? $info[1] : $info[0]);

        return array_values(array_unique([self::WIDTHS[0], ...array_filter(self::WIDTHS, fn (int $candidate) => $candidate < $width)]));
    }

    private static function exifOrientation(string $file): int
    {
        return function_exists('exif_read_data') ? (int) (@exif_read_data($file)['Orientation'] ?? 1) : 1;
    }

    private static function memoryLimitBytes(): int
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }
        $value = (int) $limit;

        return match (strtolower(substr($limit, -1))) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }

    private static function load(string $file): ?GdImage
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($file),
            default => false,
        };
        if (! $image instanceof GdImage) {
            return null;
        }

        // Foto dari ponsel menyimpan arah putar di EXIF; terapkan agar varian tidak miring.
        if ($info[2] === IMAGETYPE_JPEG) {
            $rotated = match (self::exifOrientation($file)) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };
            if ($rotated instanceof GdImage) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $image;
    }
}
