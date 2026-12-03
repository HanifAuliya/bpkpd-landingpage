<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\Setting;
use App\Models\User;
use App\Support\SitePreview;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Tombol "Lihat di website" di CMS: setiap menu konten menunjuk ke bagian halaman publik yang benar-benar ada.
 */
class SitePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    public function test_every_mapped_location_points_to_a_marked_section(): void
    {
        // Bagian yang hanya tampil bila ada isinya: galeri beranda dan bagan resmi.
        Photo::create(['image' => 'galeri/contoh.jpg', 'title' => 'Kegiatan']);
        Setting::put(['struktur_image' => 'profil/bagan.jpg']);

        $menus = ['admin.sliders', 'admin.posts', 'admin.announcements', 'admin.photos', 'admin.documents', 'admin.settings',
            'admin.employees', 'admin.structure', 'admin.services', 'admin.service-types', 'admin.social-links', 'admin.related-links'];

        foreach ($menus as $menu) {
            $locations = SitePreview::for($menu, 'Uji');
            $this->assertNotEmpty($locations, "Menu {$menu} belum punya lokasi pratinjau.");

            foreach ($locations as $location) {
                parse_str((string) parse_url($location['url'], PHP_URL_QUERY), $query);
                $html = $this->get($location['url'])->assertOk()->getContent();

                $this->assertMatchesRegularExpression(
                    '/data-preview="[^"]*\b'.preg_quote($query['sorot'], '/').'\b[^"]*"/',
                    $html,
                    "Bagian \"{$query['sorot']}\" tidak ditemukan di {$location['url']} ({$menu})."
                );
            }
        }
    }

    public function test_menus_without_public_content_have_no_preview(): void
    {
        $this->assertSame([], SitePreview::for('admin.messages', 'Pesan'));
        $this->assertSame([], SitePreview::for('admin.account', 'Akun'));
    }

    public function test_cms_page_shows_the_button_also_after_livewire_updates(): void
    {
        $this->get(route('admin.sliders'))->assertOk()->assertSee('Lihat di website');

        // Request update Livewire: route aktif adalah route Livewire, halaman asli dibaca dari snapshot.
        $snapshot = json_encode(['memo' => ['path' => 'admin/carousel']]);
        $this->app->instance('request', Request::create('/livewire/update', 'POST', ['components' => [['snapshot' => $snapshot]]], server: ['HTTP_X_LIVEWIRE' => '1']));

        $locations = SitePreview::forCurrentPage('Carousel');
        $this->assertCount(1, $locations);
        $this->assertStringContainsString('sorot=carousel', $locations[0]['url']);
    }

    public function test_preview_mode_skips_the_loader_and_is_not_indexed(): void
    {
        $this->get(route('home', ['sorot' => 'carousel', 'menu' => 'Carousel']))
            ->assertOk()
            ->assertSee('data-preview-mode', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('class="page-loader"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-preview-mode', false)
            ->assertSee('class="page-loader"', false);
    }
}
