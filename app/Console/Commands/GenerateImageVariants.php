<?php

namespace App\Console\Commands;

use App\Support\ImageVariants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('media:variants {--seconds=0 : Berhenti setelah sekian detik (0 = tanpa batas), sisanya dilanjutkan pada run berikutnya}')]
#[Description('Buat versi kecil (WebP) untuk gambar upload yang belum punya, lalu hapus varian yang gambarnya sudah dihapus')]
class GenerateImageVariants extends Command
{
    public function handle(): int
    {
        $deadline = (int) $this->option('seconds') > 0 ? microtime(true) + (int) $this->option('seconds') : null;
        $images = collect(Storage::disk('public')->allFiles())->filter(fn (string $file) => ImageVariants::isSupportedSource($file));

        $created = 0;
        $processed = 0;
        foreach ($images as $image) {
            if ($deadline !== null && microtime(true) > $deadline) {
                $this->line('Batas waktu tercapai: '.($images->count() - $processed).' gambar dilanjutkan pada run berikutnya.');
                break;
            }
            $created += ImageVariants::generate($image);
            $processed++;
        }

        $removed = ImageVariants::pruneOrphans();
        $this->line("Gambar diperiksa: {$processed}/{$images->count()}, varian dibuat: {$created}, varian yatim dihapus: {$removed}.");

        return self::SUCCESS;
    }
}
