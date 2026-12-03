{{-- Pasang class .dark sebelum halaman digambar (pilihan tersimpan, atau ikut tema perangkat) supaya tidak berkedip --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('theme'); } catch (e) {}
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', dark);
        // Layar memuat (x-page-loader) hanya untuk halaman pertama dalam satu sesi browser; pengaman 7 detik
        // agar animasi halaman tidak tertahan bila skrip utama gagal dimuat.
        var root = document.documentElement;
        try { if (!root.hasAttribute('data-loader-force') && sessionStorage.getItem('page-loaded')) root.classList.add('is-loaded', 'loader-skip'); } catch (e) {}
        setTimeout(function () { root.classList.add('is-loaded'); }, 7000);
    })();
</script>
