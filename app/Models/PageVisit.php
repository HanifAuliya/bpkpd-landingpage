<?php

namespace App\Models;

use Database\Factories\PageVisitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class PageVisit extends Model
{
    /** @use HasFactory<PageVisitFactory> */
    use HasFactory, Prunable;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Data kunjungan disimpan 1 tahun, lalu dihapus otomatis (php artisan model:prune). */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYear());
    }

    /** Hash pengunjung harian: tanpa menyimpan IP, tidak bisa dilacak lintas hari. */
    public static function visitorHash(string $ip, string $userAgent): string
    {
        return hash('sha256', $ip.'|'.$userAgent.'|'.now()->toDateString().'|'.config('app.key'));
    }

    public static function deviceFrom(string $userAgent): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $userAgent) => 'tablet',
            (bool) preg_match('/Mobi|iPhone|iPod|Android|BlackBerry|Opera Mini|IEMobile/i', $userAgent) => 'mobile',
            default => 'desktop',
        };
    }

    public static function isBot(string $userAgent): bool
    {
        return $userAgent === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|lighthouse|curl|wget|python|httpclient|monitor/i', $userAgent);
    }
}
