<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ImageVariants;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sitemap_lists_pages_and_published_content_only(): void
    {
        $published = Post::create(['title' => 'Berita Terbit', 'body' => '<p>Isi</p>', 'is_published' => true]);
        $draft = Post::create(['title' => 'Berita Draf', 'body' => '<p>Isi</p>', 'is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.route('kontak').'</loc>', false)
            ->assertSee('<loc>'.route('berita.show', $published).'</loc>', false)
            ->assertDontSee(route('berita.show', $draft), false)
            ->assertDontSee('/admin', false);
    }

    public function test_robots_points_to_the_sitemap_and_hides_admin(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_each_page_has_its_own_description(): void
    {
        $descriptions = collect(['home', 'profil', 'layanan', 'berita.index', 'pengumuman.index', 'galeri', 'dokumen', 'kontak', 'profil.pegawai'])
            ->map(function (string $route): string {
                preg_match('/<meta name="description" content="([^"]*)"/', $this->get(route($route))->assertOk()->getContent(), $match);

                return $match[1] ?? '';
            });

        $this->assertNotContains('', $descriptions->all());
        $this->assertSame($descriptions->count(), $descriptions->unique()->count());
    }

    public function test_article_shares_its_own_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('berita/foto.jpg', UploadedFile::fake()->image('foto.jpg', 1600, 900)->getContent());
        ImageVariants::generate('berita/foto.jpg');
        $post = Post::create(['title' => 'Berita Bergambar', 'body' => '<p>Isi berita.</p>', 'image' => 'berita/foto.jpg', 'is_published' => true]);

        $this->get(route('berita.show', $post))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('variants/berita/foto-share.jpg', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<link rel="canonical" href="'.route('berita.show', $post).'">', false);
    }
}
