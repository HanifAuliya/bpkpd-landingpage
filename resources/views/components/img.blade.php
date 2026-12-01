@props([
    'path',
    'sizes' => '100vw',
    'fallback' => null,
    'eager' => false,
    'width' => 960,
])
{{--
    Gambar upload yang ringan: browser memilih versi WebP (480/960/1600 px) yang sesuai ukuran tampilnya lewat
    srcset + sizes; gambar di bawah layar baru dimuat saat mendekat (lazy). Tanpa varian, dipakai file asli.
    `eager` untuk gambar utama di atas layar (hero), agar dimuat paling awal.
--}}
@php
    $srcset = \App\Support\ImageVariants::srcset($path);
    $src = \App\Support\ImageVariants::url($path, (int) $width) ?? media($path, $fallback);
@endphp
<img src="{{ $src }}"
     @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
     loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif
     {{ $attributes }}>
