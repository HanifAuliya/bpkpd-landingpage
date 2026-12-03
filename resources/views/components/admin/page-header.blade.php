@props(['title', 'description' => null])
@php $previewLocations = \App\Support\SitePreview::forCurrentPage($title); @endphp
<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">{{ $title }}</h1>
        @if ($description)<p class="mt-1 text-slate-500 dark:text-navy-300">{{ $description }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">
        @if ($previewLocations)
            {{--
                Pratinjau: halaman publik di panel samping, digulir ke bagian yang diatur menu ini dan ditandai.
                wire:ignore agar iframe tidak dimuat ulang setiap kali komponen Livewire dirender ulang.
            --}}
            <div wire:ignore x-data="sitePreview(@js($previewLocations))" class="contents">
                <button type="button" @click="show()" @mouseenter="warm()" @focus="warm()" @touchstart.passive="warm()" class="btn-outline">
                    <x-icon name="eye" class="size-4" /> Lihat di website
                </button>

                <template x-teleport="body">
                    <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex justify-end" @keydown.escape.window="open = false" role="dialog" aria-modal="true" aria-label="Pratinjau di website">
                        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" @click="open = false"></div>

                        <aside x-show="open"
                               x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                               x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                               class="relative flex h-full w-full max-w-6xl flex-col bg-white shadow-2xl dark:bg-navy-900">
                            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-navy-800">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-600 dark:text-brand-300">Pratinjau website</p>
                                    <h2 class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">Di mana menu "{{ $title }}" tampil?</h2>
                                    <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-navy-300">
                                        Bagian berbingkai <span class="font-semibold text-gold-600 dark:text-gold-400">emas</span> diatur dari menu ini.
                                        Setelah menyimpan perubahan, tekan <span class="font-semibold">Muat ulang</span> untuk melihat hasilnya.
                                    </p>
                                </div>
                                <button type="button" @click="open = false" class="grid size-10 shrink-0 place-items-center rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-navy-800 dark:hover:text-white" aria-label="Tutup pratinjau">
                                    <x-icon name="x" class="size-5" />
                                </button>
                            </header>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-6 py-3 dark:border-navy-800 dark:bg-navy-950/40">
                                <div class="flex flex-wrap gap-1.5" x-show="locations.length > 1">
                                    <template x-for="(location, index) in locations" :key="index">
                                        <button type="button" @click="select(index)" x-text="location.label"
                                                class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                                                :class="index === active ? 'bg-navy-900 text-white dark:bg-brand-500' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:ring-brand-300 dark:bg-navy-800 dark:text-navy-200 dark:ring-navy-700'"></button>
                                    </template>
                                </div>
                                <p class="text-sm font-semibold text-slate-700 dark:text-navy-100" x-show="locations.length === 1" x-text="locations[0].label"></p>

                                <div class="flex items-center gap-2">
                                    <div class="flex rounded-xl bg-white p-1 ring-1 ring-slate-200 dark:bg-navy-800 dark:ring-navy-700">
                                        <button type="button" @click="setDevice('desktop')" :class="device === 'desktop' ? 'bg-brand-600 text-white' : 'text-slate-500 hover:text-slate-800 dark:text-navy-300'" class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition">
                                            <x-icon name="monitor" class="size-4" /> Desktop
                                        </button>
                                        <button type="button" @click="setDevice('mobile')" :class="device === 'mobile' ? 'bg-brand-600 text-white' : 'text-slate-500 hover:text-slate-800 dark:text-navy-300'" class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition">
                                            <x-icon name="device-mobile" class="size-4" /> HP
                                        </button>
                                    </div>
                                    <button type="button" @click="reload()" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="arrow-clockwise" class="size-4" /> Muat ulang</button>
                                    <a :href="locations[active].url" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="external" class="size-4" /> Tab baru</a>
                                </div>
                            </div>

                            <div x-ref="viewport" class="relative flex-1 overflow-hidden bg-slate-200/70 dark:bg-navy-950" @resize.window="fit()">
                                <div class="mx-auto overflow-hidden bg-white shadow-xl" :class="device === 'mobile' ? 'mt-4 rounded-[1.75rem] ring-8 ring-navy-900' : ''" :style="frameBoxStyle">
                                    <iframe x-ref="frame" :src="started ? src : 'about:blank'" @load="loading = false" title="Pratinjau website" class="block origin-top-left border-0 bg-white" :style="frameStyle"></iframe>
                                </div>
                                <div x-show="loading" x-transition.opacity class="absolute inset-0 grid place-items-center bg-white/70 dark:bg-navy-950/70">
                                    <span class="flex items-center gap-3 text-sm font-semibold text-slate-600 dark:text-navy-200">
                                        <span class="size-5 animate-spin rounded-full border-2 border-brand-500 border-t-transparent"></span> Memuat pratinjau...
                                    </span>
                                </div>
                            </div>
                        </aside>
                    </div>
                </template>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
