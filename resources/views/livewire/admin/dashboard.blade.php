<div>
    <div class="relative isolate mb-8 overflow-hidden rounded-[2rem] bg-navy-950 p-8 text-white shadow-xl shadow-navy-900/10 sm:p-10 dark:ring-1 dark:ring-white/10">
        <img src="{{ asset('images/gedung-bpkpd-sm.jpg') }}" alt="" class="absolute inset-0 -z-20 size-full object-cover object-[65%_45%] opacity-40">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy-950 via-navy-950/90 to-brand-900/50"></div>
        <div class="bg-lines absolute inset-0 -z-10"></div>
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div>
                <p class="flex items-center gap-3 text-xs font-bold uppercase tracking-[0.2em] text-gold-300"><span class="h-px w-8 bg-gold-400"></span>Selamat datang kembali</p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ auth()->user()->name }}</h1>
                <p class="mt-2 max-w-lg text-navy-200">Kelola seluruh konten website {{ setting('nama_singkat') }} {{ setting('daerah') }} dari sini.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.posts') }}" wire:navigate class="btn-gold !px-5 !py-3"><x-icon name="plus" class="size-4" /> Tulis berita</a>
                <a href="{{ route('home') }}" target="_blank" class="btn-ghost !px-5 !py-3 backdrop-blur">Lihat website <x-icon name="arrow-up-right" class="size-4" /></a>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($stats as [$label, $value, $icon, $route])
            <a href="{{ route($route) }}" wire:navigate data-spotlight style="--spot-color: rgb(13 148 136 / .12)" class="card card-hover group flex items-center gap-5 p-6">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-950 text-brand-600 dark:text-brand-400 transition group-hover:bg-brand-700 group-hover:text-white"><x-icon :name="$icon" weight="duotone" class="size-7" /></span>
                <div>
                    <p class="text-3xl font-extrabold text-slate-900 dark:text-white" x-data="counter({{ $value }}, 900)" x-text="value">{{ $value }}</p>
                    <p class="text-sm font-medium text-slate-500 dark:text-navy-300">{{ $label }}</p>
                </div>
            </a>
        @endforeach
    </div>

    {{-- ANALISIS PENGUNJUNG --}}
    @php
        $a = $analytics;
        $chart = $a['chart'];
        $points = $a['series']->values()->map(fn ($p, $i) => [
            'x' => $chart['points'][$i]['x'] / $chart['width'] * 100,
            'y' => $chart['points'][$i]['y'] / $chart['height'] * 100,
            'date' => $p['date']->translatedFormat('l, d M Y'),
            'visitors' => $p['visitors'],
            'views' => $p['views'],
        ]);
        $labelEvery = max(1, (int) ceil($a['range'] / 6));
        $listMax = fn ($rows) => max(1, $rows->max('count') ?? 1);
    @endphp
    <section class="mt-8" aria-labelledby="judul-analisis">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="judul-analisis" class="text-xl font-extrabold text-slate-900 dark:text-white">Analisis pengunjung</h2>
                <p class="text-sm text-slate-500 dark:text-navy-300">Kunjungan halaman publik website. Admin yang login dan bot tidak dihitung.</p>
            </div>
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-navy-800 dark:bg-navy-900" role="group" aria-label="Rentang waktu">
                @foreach (\App\Livewire\Admin\Dashboard::RANGES as $days)
                    <button type="button" wire:click="setRange({{ $days }})" aria-pressed="{{ $a['range'] === $days ? 'true' : 'false' }}"
                            class="rounded-lg px-3.5 py-1.5 text-sm font-semibold transition {{ $a['range'] === $days ? 'bg-navy-900 text-white dark:bg-brand-600' : 'text-slate-600 hover:bg-slate-100 dark:text-navy-200 dark:hover:bg-navy-800' }}">
                        {{ $days }} hari
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Stat tiles --}}
        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" wire:loading.class="opacity-60" wire:target="setRange">
            @foreach ([
                ['Pengunjung hari ini', $a['today']['visitors'], null, 'user'],
                ['Halaman dilihat hari ini', $a['today']['views'], null, 'eye'],
                ['Pengunjung '.$a['range'].' hari', $a['totals']['visitors'], $a['deltas']['visitors'], 'users'],
                ['Halaman dilihat '.$a['range'].' hari', $a['totals']['views'], $a['deltas']['views'], 'chart'],
            ] as [$label, $value, $delta, $icon])
                <div class="card p-5">
                    <p class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-navy-300"><x-icon :name="$icon" weight="duotone" class="size-4 text-brand-600 dark:text-brand-400" /> {{ $label }}</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ number_format($value, 0, ',', '.') }}</p>
                    @if ($delta !== null)
                        <p class="mt-1 text-xs font-semibold {{ $delta >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% <span class="font-normal text-slate-500 dark:text-navy-400">vs {{ $a['range'] }} hari sebelumnya</span>
                        </p>
                    @elseif (str_contains($label, 'hari ini'))
                        <p class="mt-1 text-xs text-slate-500 dark:text-navy-400">{{ now()->translatedFormat('d F Y') }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500 dark:text-navy-400">Belum ada data periode sebelumnya</p>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Tren harian (area chart, satu seri) --}}
        <div class="card mt-4 p-6" x-data="{ points: @js($points), active: null }">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-extrabold text-slate-900 dark:text-white">Pengunjung per hari</h3>
                <p class="text-sm text-slate-500 dark:text-navy-300">{{ $a['series']->first()['date']->translatedFormat('d M') }} – {{ $a['series']->last()['date']->translatedFormat('d M Y') }}</p>
            </div>

            <div class="mt-6 flex gap-3">
                {{-- Sumbu Y --}}
                <div class="relative h-56 w-8 shrink-0 text-right text-xs tabular-nums text-slate-500 dark:text-navy-400" aria-hidden="true">
                    @foreach ($chart['ticks'] as $tick)
                        <span class="absolute right-0 -translate-y-1/2" style="top: {{ $tick['y'] / $chart['height'] * 100 }}%">{{ number_format($tick['value'], 0, ',', '.') }}</span>
                    @endforeach
                </div>

                <div class="relative h-56 flex-1" @mouseleave="active = null">
                    <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" role="img"
                         aria-label="Grafik pengunjung per hari, {{ $a['range'] }} hari terakhir. Total {{ $a['totals']['visitors'] }} pengunjung.">
                        @foreach ($chart['ticks'] as $tick)
                            <line x1="0" x2="{{ $chart['width'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" stroke="var(--chart-grid)" stroke-width="1" vector-effect="non-scaling-stroke" />
                        @endforeach
                        <path d="{{ $chart['area'] }}" fill="var(--chart-series)" fill-opacity="0.1" />
                        <path d="{{ $chart['line'] }}" fill="none" stroke="var(--chart-series)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    </svg>

                    {{-- Titik akhir (hari ini) dan crosshair hover; HTML agar tidak ikut melar bersama SVG --}}
                    @php $last = $points->last(); @endphp
                    <span class="pointer-events-none absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[var(--chart-series)] ring-2 ring-white dark:ring-navy-900" style="left: {{ $last['x'] }}%; top: {{ $last['y'] }}%" x-show="active === null"></span>
                    <template x-if="active !== null">
                        <div class="pointer-events-none absolute inset-y-0" :style="`left: ${points[active].x}%`">
                            <span class="absolute inset-y-0 w-px bg-slate-300 dark:bg-navy-600"></span>
                            <span class="absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[var(--chart-series)] ring-2 ring-white dark:ring-navy-900" :style="`top: ${points[active].y}%`"></span>
                        </div>
                    </template>
                    <template x-if="active !== null">
                        <div class="pointer-events-none absolute top-0 z-10 w-44 rounded-xl border border-slate-200 bg-white p-3 text-xs shadow-lg dark:border-navy-700 dark:bg-navy-900"
                             :style="points[active].x > 70 ? `right: ${100 - points[active].x}%; margin-right: 10px` : `left: ${points[active].x}%; margin-left: 10px`">
                            <p class="font-semibold text-slate-900 dark:text-white" x-text="points[active].date"></p>
                            <p class="mt-1.5 flex items-center justify-between gap-3 text-slate-600 dark:text-navy-200"><span class="flex items-center gap-1.5"><span class="h-0.5 w-3 rounded bg-[var(--chart-series)]"></span>Pengunjung</span><b class="tabular-nums text-slate-900 dark:text-white" x-text="points[active].visitors"></b></p>
                            <p class="mt-1 flex items-center justify-between gap-3 text-slate-500 dark:text-navy-300"><span>Halaman dilihat</span><span class="tabular-nums" x-text="points[active].views"></span></p>
                        </div>
                    </template>

                    {{-- Area hover per hari (lebih lebar dari titiknya) --}}
                    <div class="absolute inset-0 flex">
                        @foreach ($points as $i => $point)
                            <button type="button" class="h-full flex-1 cursor-crosshair focus:outline-none" @mouseenter="active = {{ $i }}" @focus="active = {{ $i }}" @blur="active = null"
                                    aria-label="{{ $point['date'] }}: {{ $point['visitors'] }} pengunjung, {{ $point['views'] }} halaman dilihat"></button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Sumbu X --}}
            <div class="relative ml-11 mt-2 h-4 text-xs text-slate-500 dark:text-navy-400" aria-hidden="true">
                @foreach ($a['series'] as $i => $point)
                    @if ($i % $labelEvery === 0 || $loop->last)
                        <span class="absolute whitespace-nowrap {{ $loop->first ? '' : ($loop->last ? '-translate-x-full' : '-translate-x-1/2') }}" style="left: {{ $points[$i]['x'] }}%">{{ $point['date']->translatedFormat('d M') }}</span>
                    @endif
                @endforeach
            </div>

            <details class="mt-5 text-sm">
                <summary class="cursor-pointer font-semibold text-brand-700 dark:text-brand-300">Lihat data dalam tabel</summary>
                <div class="mt-3 max-h-64 overflow-y-auto rounded-xl border border-slate-200 dark:border-navy-800">
                    <table class="w-full text-left">
                        <thead class="sticky top-0 bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:bg-navy-800 dark:text-navy-300">
                            <tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2 text-right">Pengunjung</th><th class="px-4 py-2 text-right">Halaman dilihat</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-navy-800">
                            @foreach ($a['series']->reverse() as $point)
                                <tr class="text-slate-700 dark:text-navy-200"><td class="px-4 py-2">{{ $point['date']->translatedFormat('D, d M Y') }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $point['visitors'] }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $point['views'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </div>

        {{-- Rincian: halaman, sumber, perangkat (batang horizontal satu warna) --}}
        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            @foreach ([
                ['Halaman terpopuler', $a['pages'], 'Belum ada kunjungan.'],
                ['Sumber kunjungan', $a['referrers'], 'Belum ada data.'],
                ['Perangkat', $a['devices'], 'Belum ada data.'],
            ] as [$title, $rows, $empty])
                @php $max = $listMax($rows); $sum = max(1, $rows->sum('count')); @endphp
                <div class="card p-6">
                    <h3 class="font-extrabold text-slate-900 dark:text-white">{{ $title }}</h3>
                    <ul class="mt-4 space-y-3.5">
                        @forelse ($rows as $row)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="min-w-0 truncate text-slate-700 dark:text-navy-200" title="{{ $row['path'] ?? $row['label'] }}">{{ $row['label'] }}</span>
                                    <span class="shrink-0 tabular-nums font-semibold text-slate-900 dark:text-white">{{ number_format($row['count'], 0, ',', '.') }} <span class="font-normal text-slate-500 dark:text-navy-400">· {{ round($row['count'] / $sum * 100) }}%</span></span>
                                </div>
                                <div class="mt-1.5 h-2 rounded-r bg-slate-100 dark:bg-navy-800">
                                    <div class="h-full rounded-r bg-[var(--chart-series)]" style="width: {{ max(2, $row['count'] / $max * 100) }}%"></div>
                                </div>
                            </li>
                        @empty
                            <li class="py-4 text-center text-sm text-slate-500 dark:text-navy-300">{{ $empty }}</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-slate-900 dark:text-white">Berita terpopuler</h2>
                <span class="text-sm text-slate-400 dark:text-navy-400">{{ number_format($totalViews) }} total dibaca</span>
            </div>
            <ul class="mt-4 divide-y divide-slate-100 dark:divide-navy-800">
                @forelse ($popular as $i => $post)
                    <li class="flex items-center gap-4 py-3">
                        <span class="grid size-8 place-items-center rounded-lg bg-slate-100 dark:bg-navy-800 text-sm font-bold text-slate-500 dark:text-navy-300">{{ $i + 1 }}</span>
                        <span class="flex-1 truncate font-semibold text-slate-700 dark:text-navy-200">{{ $post->title }}</span>
                        <span class="flex items-center gap-1 text-sm text-slate-400 dark:text-navy-400"><x-icon name="eye" class="size-4" /> {{ number_format($post->views) }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-slate-400 dark:text-navy-400">Belum ada berita.</li>
                @endforelse
            </ul>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-slate-900 dark:text-white">Pesan terbaru</h2>
                <a href="{{ route('admin.messages') }}" wire:navigate class="text-sm font-semibold text-brand-700 dark:text-brand-300">Lihat semua</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100 dark:divide-navy-800">
                @forelse ($messages as $msg)
                    <li class="flex items-start gap-4 py-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 dark:bg-brand-950 text-sm font-bold text-brand-700 dark:text-brand-300">{{ strtoupper(substr($msg->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-semibold text-slate-800 dark:text-navy-100">{{ $msg->name }} @unless($msg->read_at)<span class="size-2 rounded-full bg-gold-400"></span>@endunless</p>
                            <p class="truncate text-sm text-slate-500 dark:text-navy-300">{{ $msg->subject ?: $msg->body }}</p>
                        </div>
                        <span class="text-xs text-slate-400 dark:text-navy-400">{{ $msg->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-slate-400 dark:text-navy-400">Belum ada pesan.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <p class="mt-6 text-center text-xs text-slate-400 dark:text-navy-400">Dokumen telah diunduh {{ number_format($totalDownloads) }} kali.</p>
</div>
