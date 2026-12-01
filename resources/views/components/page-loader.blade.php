{{--
    Layar memuat halaman pertama dalam satu sesi browser (halaman berikutnya memakai bilah tipis di atas).
    Logo dengan cincin berputar + gelombang, huruf nama instansi naik bergantian, persentase mengikuti proses
    pemuatan sebenarnya (resources/js/app.js), lalu layar terangkat seperti tirai. Disembunyikan lewat
    html.is-loaded; tanpa JavaScript tetap hilang sendiri (animasi failsafe di CSS).
--}}
@php $name = setting('nama_singkat', 'BPKPD'); @endphp
<div class="page-loader" role="status" aria-live="polite" aria-label="Memuat halaman">
    <div class="pl-grid" aria-hidden="true"></div>
    <div class="pl-glow" aria-hidden="true"></div>

    <div class="pl-center">
        <div class="pl-emblem" aria-hidden="true">
            <span class="pl-ripple"></span>
            <span class="pl-ripple" style="--ripple-delay: 1.1s"></span>
            <span class="pl-orbit"></span>
            <span class="pl-orbit-dot"></span>
            <div class="pl-logo">
                <x-logo class="size-16" />
                <span class="pl-shine"></span>
            </div>
        </div>

        <p class="pl-title" aria-hidden="true">
            @foreach (mb_str_split($name) as $index => $letter)<span style="--i: {{ $index }}">{{ $letter }}</span>@endforeach
        </p>
        <p class="pl-subtitle">{{ setting('daerah', 'Kabupaten Hulu Sungai Tengah') }}</p>

        <div class="pl-progress" aria-hidden="true">
            <div class="pl-track"><span data-loader-bar></span></div>
            <span class="pl-percent"><span data-loader-percent>0</span>%</span>
        </div>
    </div>

    <p class="pl-footer" aria-hidden="true"><span></span>Situs resmi {{ $name }} &middot; {{ setting('daerah', 'Kabupaten Hulu Sungai Tengah') }}<span></span></p>
</div>
