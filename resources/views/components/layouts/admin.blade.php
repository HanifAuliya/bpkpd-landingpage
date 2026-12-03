@props(['title' => 'Dashboard'])
@php
    $unread = \App\Models\Message::whereNull('read_at')->count();
    $menu = [
        'Utama' => [
            ['Dashboard', 'admin.dashboard', 'dashboard'],
            ['Pesan Masuk', 'admin.messages', 'inbox', $unread],
        ],
        'Konten' => [
            ['Carousel', 'admin.sliders', 'slides'],
            ['Berita', 'admin.posts', 'newspaper'],
            ['Pengumuman', 'admin.announcements', 'megaphone'],
            ['Galeri Foto', 'admin.photos', 'image'],
            ['Dokumen', 'admin.documents', 'file'],
        ],
        'Profil & Layanan' => [
            ['Profil Instansi', 'admin.settings', 'building'],
            ['Data Pegawai', 'admin.employees', 'users'],
            ['Struktur Organisasi', 'admin.structure', 'tree'],
            ['Pelayanan', 'admin.services', 'grid'],
            ['Jenis Pelayanan', 'admin.service-types', 'list'],
            ['Media Sosial', 'admin.social-links', 'share'],
            ['Link Terkait', 'admin.related-links', 'link'],
        ],
        'Sistem' => [
            ['Pengguna', 'admin.users', 'shield'],
            ['Akun Saya', 'admin.account', 'user'],
        ],
    ];
@endphp
<!DOCTYPE html>
@php $showPageLoader = (bool) session('show_page_loader'); @endphp
<html lang="id" @if ($showPageLoader) data-loader-force @else class="is-loaded loader-skip" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | CMS {{ setting('nama_singkat', 'BPKPD') }}</title>
    <link rel="icon" href="{{ media(setting('logo'), asset('images/favicon-bpkpd.png')) }}">
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 font-sans dark:bg-navy-950" x-data="{ sidebar: false }">
    @if ($showPageLoader)<x-page-loader />@endif
    {{-- Sidebar --}}
    <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-navy-950/60 backdrop-blur-sm lg:hidden" @click="sidebar = false"></div>
    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col overflow-hidden border-r border-white/5 bg-navy-950 text-white transition-transform duration-300">
        <div class="bg-lines pointer-events-none absolute inset-0"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand-500 via-brand-400 to-gold-400"></div>
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="relative flex items-center gap-3 px-6 pb-6 pt-7">
            <x-logo class="size-11" />
            <div class="leading-tight">
                <p class="font-extrabold">{{ setting('nama_singkat', 'BPKPD') }} <span class="text-gold-400">CMS</span></p>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-navy-300">Panel Admin</p>
            </div>
        </a>
        <nav class="relative flex-1 space-y-6 overflow-y-auto px-4 pb-6">
            @foreach ($menu as $group => $items)
                <div>
                    <p class="px-3 text-[11px] font-bold uppercase tracking-[0.2em] text-navy-400">{{ $group }}</p>
                    <div class="mt-2 space-y-0.5">
                        @foreach ($items as $item)
                            @php $active = request()->routeIs($item[1]); @endphp
                            <a href="{{ route($item[1]) }}" wire:navigate @if($active) aria-current="page" @endif
                               class="group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active ? 'bg-white/[0.08] text-white' : 'text-navy-300 hover:bg-white/5 hover:text-white' }}">
                                @if ($active)<span class="absolute -left-4 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full bg-gold-400"></span>@endif
                                <x-icon :name="$item[2]" weight="duotone" class="size-5 {{ $active ? 'text-gold-300' : 'text-navy-400 group-hover:text-white' }}" />
                                <span class="flex-1">{{ $item[0] }}</span>
                                @if (! empty($item[3]))<span class="rounded-full bg-gold-400 px-2 py-0.5 text-[11px] font-bold text-navy-950">{{ $item[3] }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <div class="relative border-t border-white/10 p-4">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-navy-300 hover:bg-white/5 hover:text-white">
                <x-icon name="globe" weight="duotone" class="size-5" /> Lihat website <x-icon name="arrow-up-right" class="ml-auto size-3.5" />
            </a>
        </div>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200 bg-white/80 px-4 py-3 backdrop-blur-xl sm:px-8 dark:border-navy-800 dark:bg-navy-900/80">
            <button @click="sidebar = true" class="grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-600 lg:hidden dark:border-navy-700 dark:text-navy-200" aria-label="Menu"><x-icon name="menu" /></button>
            <p class="hidden items-center gap-2 text-sm text-slate-500 sm:flex dark:text-navy-300"><x-icon name="calendar" weight="duotone" class="size-4 text-brand-600 dark:text-brand-400" /> {{ now()->translatedFormat('l, d F Y') }}</p>
            <div class="ml-auto flex items-center gap-2" x-data="{ open: false }">
                <x-theme-toggle />
                <button @click="open = !open" @click.outside="open = false" class="flex items-center gap-3 rounded-xl py-1 pl-1 pr-3 hover:bg-slate-100 dark:hover:bg-navy-800">
                    <span class="grid size-9 place-items-center rounded-lg bg-gradient-to-br from-brand-500 to-brand-800 text-sm font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden text-left text-sm sm:block"><span class="block font-bold text-slate-800 dark:text-white">{{ auth()->user()->name }}</span><span class="block text-xs text-slate-500 dark:text-navy-400">{{ auth()->user()->email }}</span></span>
                    <x-icon name="chevron-down" class="size-4 text-slate-400" />
                </button>
                <div x-show="open" x-cloak x-transition class="absolute right-4 top-16 w-52 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl sm:right-8 dark:border-navy-700 dark:bg-navy-900">
                    <a href="{{ route('admin.account') }}" wire:navigate class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:text-navy-200 dark:hover:bg-navy-800"><x-icon name="user" class="size-4" /> Akun saya</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"><x-icon name="logout" class="size-4" /> Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="admin-page-enter p-4 sm:p-8">
            {{ $slot }}
        </main>
    </div>

    {{-- Toasts --}}
    <div x-data="{ toasts: [] }"
         @toast.window="const t = { id: Date.now(), message: $event.detail.message, type: $event.detail.type ?? 'success' }; toasts.push(t); setTimeout(() => toasts = toasts.filter(x => x.id !== t.id), 3500)"
         class="pointer-events-none fixed bottom-6 right-6 z-[100] space-y-3">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition:enter="transition duration-300" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 class="pointer-events-auto flex items-center gap-3 rounded-2xl px-5 py-3.5 text-sm font-semibold text-white shadow-2xl ring-1 ring-white/10"
                 :class="t.type === 'error' ? 'bg-rose-600' : 'bg-navy-900'">
                <span class="grid size-6 place-items-center rounded-full" :class="t.type === 'error' ? 'bg-white/20' : 'bg-gold-400 text-navy-950'"><x-icon name="check" class="size-3.5" /></span>
                <span x-text="t.message"></span>
            </div>
        </template>
    </div>

    @livewireScripts
</body>
</html>
