<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus data kunjungan yang lebih tua dari 1 tahun (butuh cron `php artisan schedule:run`).
Schedule::command('model:prune')->daily();

// Versi kecil (WebP) untuk gambar upload yang belum punya, dan hapus varian yang gambarnya sudah dihapus.
Schedule::command('media:variants --seconds=300')->dailyAt('02:00');
