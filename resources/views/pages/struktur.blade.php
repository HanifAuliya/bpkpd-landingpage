<x-layouts.public title="Struktur Organisasi" :description="'Struktur organisasi dan susunan pejabat '.setting('nama_dinas').' '.setting('daerah').'.'">
    <x-page-hero eyebrow="Profil" title="Struktur Organisasi" subtitle="Susunan pimpinan dan unit kerja {{ setting('nama_singkat') }} {{ setting('daerah') }}." :crumbs="['Profil' => route('profil'), 'Struktur Organisasi' => null]" />

    <section data-preview="struktur" class="relative isolate overflow-hidden py-16 sm:py-20">
        <div class="bg-dots absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_top,black,transparent_70%)]"></div>
        <div class="container-x">
            @forelse ($roots as $root)
                @php $units = $children->get($root->id, collect()); @endphp
                <div class="flex flex-col items-center {{ $loop->first ? '' : 'mt-16' }}">
                    <x-struktur-card :employee="$root" variant="root" data-reveal="zoom" />

                    @if ($units->isNotEmpty())
                        <div class="h-10 w-px bg-slate-300 dark:bg-navy-700"></div>
                        <div class="flex w-full flex-col gap-8 md:flex-row md:justify-center md:gap-0">
                            @foreach ($units as $unit)
                                <div class="relative flex flex-col items-center md:flex-1 md:px-3 md:pt-10 {{ $units->count() > 4 ? 'md:max-w-xs' : 'md:max-w-sm' }}" data-reveal="up" style="--delay: {{ $loop->index * 90 }}ms">
                                    @if ($units->count() > 1)
                                        <span class="absolute top-0 hidden h-px bg-slate-300 md:block dark:bg-navy-700 {{ $loop->first ? 'left-1/2 right-0' : ($loop->last ? 'left-0 right-1/2' : 'inset-x-0') }}"></span>
                                    @endif
                                    <span class="absolute left-1/2 top-0 hidden h-10 w-px bg-slate-300 md:block dark:bg-navy-700"></span>

                                    <x-struktur-card :employee="$unit" variant="unit" />

                                    @if ($children->has($unit->id))
                                        <x-struktur-branch :nodes="$children->get($unit->id)" :children="$children" />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="card mx-auto max-w-lg p-12 text-center">
                    <x-icon name="tree" weight="duotone" class="mx-auto size-12 text-slate-300 dark:text-navy-600" />
                    <p class="mt-4 text-slate-600 dark:text-navy-300">Bagan struktur organisasi belum diatur.</p>
                </div>
            @endforelse

            @if (setting('struktur_image'))
                <div x-data="{ zoom: false }" class="mt-20" data-reveal="up" data-preview="pimpinan">
                    <x-section-heading eyebrow="Dokumen Resmi" title="Bagan struktur organisasi" subtitle="Bagan resmi sesuai peraturan yang berlaku. Klik gambar untuk memperbesar." />
                    <div class="card mt-8 overflow-hidden p-4 sm:p-8">
                        <x-img :path="setting('struktur_image')" :width="1600" sizes="(min-width: 1280px) 1150px, 100vw" alt="Bagan struktur organisasi {{ setting('nama_singkat') }}" x-on:click="zoom = true" class="mx-auto w-full cursor-zoom-in rounded-lg bg-white" />
                    </div>
                    <template x-teleport="body">
                        <div x-show="zoom" x-cloak x-transition.opacity @click="zoom = false" @keydown.escape.window="zoom = false" class="fixed inset-0 z-[90] grid cursor-zoom-out place-items-center overflow-auto bg-navy-950/95 p-6">
                            <img x-bind:src="zoom ? @js(media(setting('struktur_image'))) : ''" alt="" class="max-w-none rounded-lg bg-white lg:max-w-[140vw]">
                        </div>
                    </template>
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
