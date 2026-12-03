<?php

namespace App\Support;

use Illuminate\Http\Request;
use Livewire\Livewire;
use Throwable;

/**
 * Peta menu CMS → bagian website yang diaturnya, untuk tombol "Lihat di website" di setiap halaman CMS.
 *
 * Setiap lokasi: label, route halaman publik, dan kunci bagian (atribut data-preview di halaman publik).
 * Halaman publik yang dibuka dengan ?sorot=<kunci> menggulir ke bagian itu dan menandainya.
 */
class SitePreview
{
    /**
     * @var array<string, array<int, array{label: string, route: string, section: string, tab?: string}>>
     */
    private const MAP = [
        'admin.sliders' => [
            ['label' => 'Beranda · gambar besar paling atas', 'route' => 'home', 'section' => 'carousel'],
        ],
        'admin.posts' => [
            ['label' => 'Beranda · Berita terbaru', 'route' => 'home', 'section' => 'berita'],
            ['label' => 'Halaman Berita', 'route' => 'berita.index', 'section' => 'berita'],
        ],
        'admin.announcements' => [
            ['label' => 'Beranda · pengumuman berjalan & daftar', 'route' => 'home', 'section' => 'pengumuman'],
            ['label' => 'Halaman Pengumuman', 'route' => 'pengumuman.index', 'section' => 'pengumuman'],
        ],
        'admin.photos' => [
            ['label' => 'Beranda · Galeri', 'route' => 'home', 'section' => 'galeri'],
            ['label' => 'Halaman Galeri Foto', 'route' => 'galeri', 'section' => 'galeri'],
        ],
        'admin.documents' => [
            ['label' => 'Halaman Dokumen', 'route' => 'dokumen', 'section' => 'dokumen'],
        ],
        'admin.settings' => [
            ['label' => 'Identitas · header, Tentang, footer', 'route' => 'home', 'section' => 'identitas', 'tab' => 'umum'],
            ['label' => 'Visi & Misi · Beranda', 'route' => 'home', 'section' => 'visi', 'tab' => 'visi'],
            ['label' => 'Visi, Misi, Tugas & Fungsi · Profil', 'route' => 'profil', 'section' => 'visi'],
            ['label' => 'Sambutan pimpinan · Beranda', 'route' => 'home', 'section' => 'pimpinan', 'tab' => 'kepala'],
            ['label' => 'Bagan resmi · Struktur Organisasi', 'route' => 'profil.struktur', 'section' => 'pimpinan'],
            ['label' => 'Kontak · Beranda & footer', 'route' => 'home', 'section' => 'kontak', 'tab' => 'kontak'],
            ['label' => 'Halaman Kontak', 'route' => 'kontak', 'section' => 'kontak'],
        ],
        'admin.employees' => [
            ['label' => 'Halaman Data Pegawai', 'route' => 'profil.pegawai', 'section' => 'pegawai'],
            ['label' => 'Bagan Struktur Organisasi', 'route' => 'profil.struktur', 'section' => 'struktur'],
        ],
        'admin.structure' => [
            ['label' => 'Bagan Struktur Organisasi', 'route' => 'profil.struktur', 'section' => 'struktur'],
        ],
        'admin.services' => [
            ['label' => 'Beranda · Layanan online', 'route' => 'home', 'section' => 'layanan'],
            ['label' => 'Halaman Layanan', 'route' => 'layanan', 'section' => 'layanan'],
        ],
        'admin.service-types' => [
            ['label' => 'Halaman Layanan · Jenis layanan & persyaratan', 'route' => 'layanan', 'section' => 'jenis-layanan'],
        ],
        'admin.social-links' => [
            ['label' => 'Bagian atas & bawah semua halaman', 'route' => 'home', 'section' => 'sosmed'],
        ],
        'admin.related-links' => [
            ['label' => 'Beranda · Tautan terkait', 'route' => 'home', 'section' => 'tautan'],
        ],
    ];

    /**
     * Lokasi untuk halaman CMS yang sedang dibuka (juga saat request Livewire, lewat URL halaman aslinya).
     *
     * @return array<int, array{label: string, url: string, tab: string|null}>
     */
    public static function forCurrentPage(string $menu): array
    {
        return self::for(self::currentRouteName(), $menu);
    }

    /**
     * @return array<int, array{label: string, url: string, tab: string|null}>
     */
    public static function for(?string $routeName, string $menu): array
    {
        return collect(self::MAP[$routeName] ?? [])
            ->map(fn (array $location) => [
                'label' => $location['label'],
                'url' => route($location['route'], ['sorot' => $location['section'], 'menu' => $menu]),
                'tab' => $location['tab'] ?? null,
            ])
            ->all();
    }

    private static function currentRouteName(): ?string
    {
        if (! Livewire::isLivewireRequest()) {
            return request()->route()?->getName();
        }

        try {
            return app('router')->getRoutes()->match(Request::create('/'.ltrim((string) Livewire::originalPath(), '/')))->getName();
        } catch (Throwable) {
            return null;
        }
    }
}
