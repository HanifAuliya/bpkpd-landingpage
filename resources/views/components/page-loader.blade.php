{{--
    Layar memuat halaman: tampil saat pertama kali situs dibuka dalam satu sesi browser, sampai halaman selesai
    dimuat (maks. ±4 detik). Perpindahan halaman berikutnya memakai bilah loading tipis di atas layar.
    Disembunyikan oleh class html.is-loaded (lihat theme-script & app.js); tanpa JavaScript hilang sendiri.
--}}
<div class="page-loader" role="status" aria-live="polite">
    <div class="page-loader-content">
        <div class="page-loader-mark">
            <span class="page-loader-ring" aria-hidden="true"></span>
            <x-logo class="relative size-16" />
        </div>
        <p class="mt-6 text-sm font-extrabold uppercase tracking-[0.3em] text-navy-900 dark:text-white">{{ setting('nama_singkat', 'BPKPD') }} HST</p>
        <p class="mt-1 text-xs text-slate-500 dark:text-navy-300">Memuat halaman&hellip;</p>
        <span class="page-loader-track" aria-hidden="true"><span></span></span>
    </div>
</div>
