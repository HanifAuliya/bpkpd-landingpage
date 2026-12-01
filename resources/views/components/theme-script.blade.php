{{-- Pasang class .dark sebelum halaman digambar (pilihan tersimpan, atau ikut tema perangkat) supaya tidak berkedip --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('theme'); } catch (e) {}
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', dark);
        // Layar memuat (x-page-loader) hanya untuk halaman pertama dalam satu sesi browser.
        try { if (sessionStorage.getItem('page-loaded')) document.documentElement.classList.add('is-loaded'); } catch (e) {}
    })();
</script>
