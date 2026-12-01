<?php

namespace App\Livewire\Admin;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Message;
use App\Models\PageVisit;
use App\Models\Photo;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    /** Rentang analisis pengunjung dalam hari. */
    #[Url(as: 'rentang', except: 30)]
    public int $range = 30;

    public const RANGES = [7, 30, 90];

    public function setRange(int $days): void
    {
        $this->range = in_array($days, self::RANGES, true) ? $days : 30;
    }

    /** Label halaman yang mudah dibaca dari nama route. */
    private const PAGE_LABELS = [
        'home' => 'Beranda',
        'profil' => 'Profil',
        'profil.struktur' => 'Struktur Organisasi',
        'profil.pegawai' => 'Data Pegawai',
        'layanan' => 'Layanan',
        'berita.index' => 'Indeks Berita',
        'pengumuman.index' => 'Pengumuman',
        'galeri' => 'Galeri Foto',
        'dokumen' => 'Dokumen',
        'kontak' => 'Kontak',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function visitorAnalytics(): array
    {
        $range = in_array($this->range, self::RANGES, true) ? $this->range : 30;
        $start = today()->subDays($range - 1);
        $previousStart = $start->copy()->subDays($range);

        $daily = PageVisit::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $series = collect(range(0, $range - 1))->map(function (int $offset) use ($start, $daily): array {
            $date = $start->copy()->addDays($offset);
            $row = $daily->get($date->toDateString());

            return ['date' => $date, 'visitors' => (int) ($row->visitors ?? 0), 'views' => (int) ($row->views ?? 0)];
        });

        $previous = PageVisit::query()
            ->where('created_at', '>=', $previousStart)
            ->where('created_at', '<', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('day')
            ->get();

        $today = $series->last();
        $totals = ['visitors' => $series->sum('visitors'), 'views' => $series->sum('views')];
        $previousTotals = ['visitors' => (int) $previous->sum('visitors'), 'views' => (int) $previous->sum('views')];

        return [
            'range' => $range,
            'series' => $series,
            'chart' => $this->chartGeometry($series),
            'today' => $today,
            'totals' => $totals,
            'deltas' => collect($totals)->map(fn (int $value, string $key): ?float => $previousTotals[$key] > 0
                ? round(($value - $previousTotals[$key]) / $previousTotals[$key] * 100)
                : null)->all(),
            'pages' => $this->topPages($start),
            'referrers' => $this->breakdown($start, 'referrer_host', 'Langsung / tidak diketahui', 5),
            'devices' => $this->breakdown($start, 'device', 'Lainnya', 3, ['desktop' => 'Komputer', 'mobile' => 'Ponsel', 'tablet' => 'Tablet']),
        ];
    }

    /**
     * Koordinat area chart (viewBox 800 x 220) dan tick sumbu Y yang bulat.
     *
     * @param  Collection<int, array{date: Carbon, visitors: int, views: int}>  $series
     * @return array<string, mixed>
     */
    protected function chartGeometry(Collection $series): array
    {
        $width = 800;
        $height = 220;
        $max = max(1, (int) $series->max('visitors'));
        $step = $this->niceStep($max);
        $ceiling = (int) (ceil($max / $step) * $step);
        $count = max(1, $series->count() - 1);

        $points = $series->values()->map(fn (array $point, int $index): array => [
            'x' => round($index / $count * $width, 2),
            'y' => round($height - ($point['visitors'] / $ceiling) * $height, 2),
        ]);

        $line = $points->map(fn (array $p, int $i): string => ($i === 0 ? 'M' : 'L').$p['x'].' '.$p['y'])->join(' ');

        return [
            'width' => $width,
            'height' => $height,
            'line' => $line,
            'area' => $line.' L'.$width.' '.$height.' L0 '.$height.' Z',
            'points' => $points,
            'ticks' => collect(range(0, $ceiling, $step))->map(fn (int $value): array => ['value' => $value, 'y' => round($height - $value / $ceiling * $height, 2)]),
        ];
    }

    /** Jarak tick sumbu Y yang bulat (1, 2, 5, 10, 20, 50, ...) untuk sekitar 4 garis. */
    protected function niceStep(int $max): int
    {
        if ($max <= 5) {
            return 1;
        }

        $raw = $max / 4;
        $magnitude = 10 ** floor(log10($raw));
        $fraction = $raw / $magnitude;
        $nice = match (true) {
            $fraction <= 1 => 1,
            $fraction <= 2 => 2,
            $fraction <= 5 => 5,
            default => 10,
        };

        return (int) ($nice * $magnitude);
    }

    /**
     * @return Collection<int, array{label: string, path: string, count: int}>
     */
    protected function topPages(Carbon $start): Collection
    {
        $rows = PageVisit::query()
            ->where('created_at', '>=', $start)
            ->select('path', 'route_name', DB::raw('COUNT(*) as total'))
            ->groupBy('path', 'route_name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $slugs = $rows->whereIn('route_name', ['berita.show', 'pengumuman.show'])->map(fn ($row): string => basename($row->path));
        $titles = Post::whereIn('slug', $slugs)->pluck('title', 'slug')->merge(Announcement::whereIn('slug', $slugs)->pluck('title', 'slug'));

        return $rows->map(fn ($row): array => [
            'label' => self::PAGE_LABELS[$row->route_name] ?? $titles->get(basename($row->path)) ?? $row->path,
            'path' => $row->path,
            'count' => (int) $row->total,
        ]);
    }

    /**
     * @param  array<string, string>  $labels
     * @return Collection<int, array{label: string, count: int}>
     */
    protected function breakdown(Carbon $start, string $column, string $emptyLabel, int $limit, array $labels = []): Collection
    {
        return PageVisit::query()
            ->where('created_at', '>=', $start)
            ->select($column, DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'label' => $row->{$column} === null ? $emptyLabel : ($labels[$row->{$column}] ?? $row->{$column}),
                'count' => (int) $row->total,
            ]);
    }

    public function render(): View
    {
        return view('livewire.admin.dashboard', [
            'stats' => [
                ['Berita', Post::count(), 'newspaper', 'admin.posts'],
                ['Pengumuman', Announcement::count(), 'megaphone', 'admin.announcements'],
                ['Foto', Photo::count(), 'image', 'admin.photos'],
                ['Dokumen', Document::count(), 'file', 'admin.documents'],
                ['Pegawai', Employee::count(), 'users', 'admin.employees'],
                ['Pesan belum dibaca', Message::whereNull('read_at')->count(), 'inbox', 'admin.messages'],
            ],
            'totalViews' => Post::sum('views'),
            'totalDownloads' => Document::sum('downloads'),
            'popular' => Post::orderByDesc('views')->take(5)->get(),
            'messages' => Message::latest()->take(5)->get(),
            'analytics' => $this->visitorAnalytics(),
        ]);
    }
}
