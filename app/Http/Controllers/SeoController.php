<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Post;
use Illuminate\Http\Response;

/**
 * sitemap.xml (daftar semua halaman publik untuk mesin pencari) dan robots.txt yang menunjuk ke sitemap
 * sesuai domain aktif. Keduanya dibuat otomatis dari data, jadi berita/pengumuman baru langsung tercantum.
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = collect([
            ['home', 'daily', '1.0'],
            ['berita.index', 'daily', '0.9'],
            ['pengumuman.index', 'daily', '0.8'],
            ['layanan', 'monthly', '0.8'],
            ['profil', 'monthly', '0.7'],
            ['profil.struktur', 'monthly', '0.6'],
            ['profil.pegawai', 'monthly', '0.5'],
            ['dokumen', 'weekly', '0.7'],
            ['galeri', 'weekly', '0.6'],
            ['kontak', 'yearly', '0.5'],
        ])->map(fn (array $page) => ['loc' => route($page[0]), 'lastmod' => null, 'changefreq' => $page[1], 'priority' => $page[2]]);

        $posts = Post::published()->get(['id', 'slug', 'updated_at', 'published_at'])
            ->map(fn (Post $post) => ['loc' => route('berita.show', $post), 'lastmod' => $post->updated_at ?? $post->published_at, 'changefreq' => 'monthly', 'priority' => '0.7']);

        $announcements = Announcement::published()->get(['id', 'slug', 'updated_at', 'published_at'])
            ->map(fn (Announcement $item) => ['loc' => route('pengumuman.show', $item), 'lastmod' => $item->updated_at ?? $item->published_at, 'changefreq' => 'monthly', 'priority' => '0.6']);

        return response()
            ->view('seo.sitemap', ['urls' => $pages->concat($posts)->concat($announcements)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /livewire',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
