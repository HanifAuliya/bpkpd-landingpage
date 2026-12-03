<?php

namespace Tests\Feature;

use App\Livewire\Admin\Photos;
use App\Models\Photo;
use App\Models\User;
use App\Support\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImageVariantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function storeImage(string $path, int $width, int $height): string
    {
        Storage::disk('public')->put($path, UploadedFile::fake()->image('x.jpg', $width, $height)->getContent());

        return $path;
    }

    public function test_variants_are_created_only_for_widths_smaller_than_the_original(): void
    {
        $path = $this->storeImage('berita/besar.jpg', 1200, 800);

        $this->assertSame(3, ImageVariants::generate($path));
        Storage::disk('public')->assertExists(['variants/berita/besar-480.webp', 'variants/berita/besar-960.webp', 'variants/berita/besar-share.jpg']);
        Storage::disk('public')->assertMissing('variants/berita/besar-1600.webp');
        $this->assertSame([480, 960], array_keys(ImageVariants::existing($path)));
        [$variantWidth] = getimagesize(Storage::disk('public')->path('variants/berita/besar-960.webp'));
        $this->assertSame(960, $variantWidth);

        // Dijalankan lagi: tidak ada yang dibuat ulang.
        $this->assertSame(0, ImageVariants::generate($path));
    }

    public function test_small_image_still_gets_one_webp_version(): void
    {
        $path = $this->storeImage('pegawai/kecil.jpg', 300, 400);

        $this->assertSame(2, ImageVariants::generate($path));
        [$width] = getimagesize(Storage::disk('public')->path('variants/pegawai/kecil-480.webp'));
        $this->assertSame(300, $width);
    }

    public function test_srcset_and_url_choose_from_existing_variants(): void
    {
        $path = $this->storeImage('galeri/foto.jpg', 2000, 1500);
        $this->assertNull(ImageVariants::srcset($path));
        $this->assertNull(ImageVariants::url($path, 960));

        ImageVariants::generate($path);

        $this->assertStringContainsString('variants/galeri/foto-480.webp 480w', ImageVariants::srcset($path));
        $this->assertStringContainsString('variants/galeri/foto-1600.webp 1600w', ImageVariants::srcset($path));
        $this->assertStringEndsWith('variants/galeri/foto-960.webp', ImageVariants::url($path, 960));
        $this->assertStringEndsWith('variants/galeri/foto-480.webp', ImageVariants::url($path, 100));
    }

    public function test_external_or_non_image_paths_are_left_alone(): void
    {
        $this->assertSame([], ImageVariants::existing('https://contoh.test/a.jpg'));
        $this->assertSame([], ImageVariants::existing('/images/gedung-bpkpd.jpg'));
        $this->assertSame(0, ImageVariants::generate('dokumen/laporan.pdf'));
    }

    public function test_cms_upload_creates_variants_and_delete_removes_them(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Photos::class)
            ->call('create')
            ->set('uploads.image', UploadedFile::fake()->image('kegiatan.jpg', 1000, 700))
            ->set('form.title', 'Rapat koordinasi')
            ->call('save')
            ->assertHasNoErrors();

        $photo = Photo::firstOrFail();
        $variant = ImageVariants::variantPath($photo->image, 480);
        Storage::disk('public')->assertExists([$photo->image, $variant]);

        Livewire::test(Photos::class)->call('delete', $photo->id);

        Storage::disk('public')->assertMissing([$photo->image, $variant]);
    }

    public function test_command_fills_missing_variants_and_prunes_orphans(): void
    {
        $this->storeImage('berita/lama.jpg', 1000, 600);
        Storage::disk('public')->put('variants/berita/sudah-dihapus-480.webp', 'x');
        Storage::disk('public')->put('dokumen/laporan.pdf', 'pdf');

        $this->artisan('media:variants')
            ->expectsOutputToContain('varian dibuat: 3, varian yatim dihapus: 1')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('variants/berita/lama-960.webp');
        Storage::disk('public')->assertMissing('variants/berita/sudah-dihapus-480.webp');
    }

    public function test_public_pages_use_responsive_images(): void
    {
        $path = $this->storeImage('galeri/acara.jpg', 1800, 1200);
        ImageVariants::generate($path);
        Photo::create(['image' => $path, 'title' => 'Acara']);

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('srcset="', false)
            ->assertSee('variants/galeri/acara-480.webp 480w', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('acara-1600.webp', false);
    }

    public function test_large_original_is_shrunk_and_small_one_left_untouched(): void
    {
        $large = $this->storeImage('galeri/kamera.jpg', 4000, 3000);
        $small = $this->storeImage('galeri/kecil.jpg', 1200, 900);
        $smallBefore = Storage::disk('public')->get($small);

        $this->assertSame($large, ImageVariants::optimizeOriginal($large));
        $this->assertSame($small, ImageVariants::optimizeOriginal($small));

        [$width, $height] = getimagesize(Storage::disk('public')->path($large));
        $this->assertSame([2400, 1800], [$width, $height]);
        $this->assertSame($smallBefore, Storage::disk('public')->get($small));
    }

    public function test_heavy_opaque_png_becomes_a_much_smaller_jpeg(): void
    {
        $png = $this->noisyImage(1800, 1200);
        Storage::disk('public')->put('berita/screenshot.png', $png);
        $before = strlen($png);
        $this->assertGreaterThan(ImageVariants::COMPRESS_ABOVE_BYTES, $before);

        $path = ImageVariants::optimizeOriginal('berita/screenshot.png');

        $this->assertSame('berita/screenshot.jpg', $path);
        Storage::disk('public')->assertMissing('berita/screenshot.png');
        $this->assertSame(IMAGETYPE_JPEG, getimagesize(Storage::disk('public')->path($path))[2]);
        $this->assertLessThan($before / 2, Storage::disk('public')->size($path));
    }

    public function test_transparent_png_stays_png(): void
    {
        $image = imagecreatetruecolor(1600, 1600);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledellipse($image, 800, 800, 1200, 1200, imagecolorallocate($image, 30, 150, 140));
        ob_start();
        imagepng($image, null, 0);
        Storage::disk('public')->put('profil/logo.png', ob_get_clean());

        $path = ImageVariants::optimizeOriginal('profil/logo.png');

        $this->assertSame('profil/logo.png', $path);
        $this->assertSame(IMAGETYPE_PNG, getimagesize(Storage::disk('public')->path($path))[2]);
    }

    public function test_cms_accepts_images_up_to_ten_megabytes(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Photos::class)
            ->call('create')
            ->set('uploads.image', UploadedFile::fake()->image('besar.jpg', 1000, 700)->size(9500))
            ->set('form.title', 'Foto besar')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Photos::class)
            ->call('create')
            ->set('uploads.image', UploadedFile::fake()->image('terlalu-besar.jpg', 1000, 700)->size(10500))
            ->set('form.title', 'Foto terlalu besar')
            ->call('save')
            ->assertHasErrors('uploads.image');
    }

    /** PNG mirip foto: gradasi halus dengan butiran (berat sebagai PNG, ringan sebagai JPEG). */
    private function noisyImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(7);
        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $grain = mt_rand(-10, 10);
                $color = imagecolorallocate($image, 40 + intdiv(180 * $x, $width) + $grain, 90 + intdiv(120 * $y, $height) + $grain, 160 + $grain);
                imagefilledrectangle($image, $x, $y, $x + 1, $y + 1, $color);
            }
        }
        ob_start();
        imagepng($image, null, 6);

        return (string) ob_get_clean();
    }

    public function test_share_url_prefers_the_jpeg_preview(): void
    {
        $path = $this->storeImage('berita/bagikan.png', 1600, 900);
        $this->assertStringEndsWith('berita/bagikan.png', ImageVariants::shareUrl($path));

        ImageVariants::generate($path);

        $this->assertStringEndsWith('variants/berita/bagikan-share.jpg', ImageVariants::shareUrl($path));
        $this->assertNull(ImageVariants::shareUrl(null));
        $this->assertNull(ImageVariants::shareUrl('https://contoh.test/a.jpg'));
    }

    public function test_gallery_is_paginated(): void
    {
        foreach (range(1, 25) as $n) {
            Photo::create(['image' => "galeri/{$n}.jpg", 'title' => "Foto ke-{$n}.", 'taken_at' => now()->subDays($n)]);
        }

        $this->get(route('galeri'))->assertOk()->assertSee(['Foto ke-1.', 'Foto ke-24.'])->assertDontSee('Foto ke-25.');
        $this->get(route('galeri', ['page' => 2]))->assertOk()->assertSee('Foto ke-25.')->assertDontSee('Foto ke-24.');
    }
}
