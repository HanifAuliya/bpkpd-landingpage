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
            <a href="{{ route($route) }}" wire:navigate class="card card-hover group flex items-center gap-5 p-6">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-950 text-brand-600 dark:text-brand-400 transition group-hover:bg-brand-700 group-hover:text-white"><x-icon :name="$icon" weight="duotone" class="size-7" /></span>
                <div>
                    <p class="text-3xl font-extrabold text-slate-900 dark:text-white" x-data="counter({{ $value }}, 900)" x-text="value">{{ $value }}</p>
                    <p class="text-sm font-medium text-slate-500 dark:text-navy-300">{{ $label }}</p>
                </div>
            </a>
        @endforeach
    </div>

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
