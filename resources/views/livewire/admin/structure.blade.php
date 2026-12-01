<div>
    <x-admin.page-header title="Struktur Organisasi" description="Atur siapa yang tampil di bagan, siapa atasannya, dan urutannya. Perubahan langsung tampil di website.">
        <a href="{{ route('profil.struktur') }}" target="_blank" class="btn-outline"><x-icon name="eye" class="size-4" /> Lihat bagan</a>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Susunan bagan --}}
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-navy-800">
                <h2 class="flex items-center gap-2 font-extrabold text-slate-900 dark:text-white"><x-icon name="tree" weight="duotone" class="size-5 text-brand-600 dark:text-brand-400" /> Susunan bagan</h2>
                <span class="text-sm text-slate-500 dark:text-navy-300">{{ $outline->count() }} jabatan</span>
            </div>

            <ul class="divide-y divide-slate-100 dark:divide-navy-800">
                @forelse ($outline as $row)
                    @php $employee = $row['employee']; @endphp
                    <li wire:key="node-{{ $employee->id }}" class="flex flex-wrap items-center gap-3 py-3 pr-4 transition hover:bg-slate-50 dark:hover:bg-navy-800/50" style="padding-left: {{ 1 + $row['depth'] * 1.75 }}rem">
                        @if ($row['depth'] > 0)
                            <x-icon name="arrow-right" class="size-4 -rotate-45 text-slate-300 dark:text-navy-600" />
                        @endif
                        <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full text-sm font-bold {{ $row['depth'] === 0 ? 'bg-navy-900 text-gold-300' : 'bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300' }}">
                            @if ($employee->photo)<x-img :path="$employee->photo" :width="480" sizes="40px" alt="" class="size-full object-cover" style="object-position: {{ $employee->photoPosition() }}" />@else{{ $employee->initials() }}@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-slate-900 dark:text-white">{{ $employee->name }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-navy-300">{{ $employee->position }}</p>
                        </div>

                        <label class="sr-only" for="parent-{{ $employee->id }}">Atasan {{ $employee->name }}</label>
                        <select id="parent-{{ $employee->id }}" wire:change="setParent({{ $employee->id }}, $event.target.value)" class="form-input !w-auto max-w-56 !py-1.5 text-xs">
                            <option value="" @selected(! $employee->parent_id)>Puncak bagan</option>
                            @foreach ($inChart as $candidate)
                                @continue(in_array($candidate->id, $row['excluded'], true))
                                <option value="{{ $candidate->id }}" @selected($employee->parent_id === $candidate->id)>Di bawah: {{ \Illuminate\Support\Str::limit($candidate->position, 40) }}</option>
                            @endforeach
                        </select>

                        <div class="flex items-center gap-1">
                            <button wire:click="moveUp({{ $employee->id }})" @disabled($row['isFirst']) class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-brand-700 disabled:opacity-30 disabled:hover:bg-transparent dark:text-navy-300 dark:hover:bg-navy-800" title="Naikkan" aria-label="Naikkan urutan"><x-icon name="chevron-down" class="size-4 rotate-180" /></button>
                            <button wire:click="moveDown({{ $employee->id }})" @disabled($row['isLast']) class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-brand-700 disabled:opacity-30 disabled:hover:bg-transparent dark:text-navy-300 dark:hover:bg-navy-800" title="Turunkan" aria-label="Turunkan urutan"><x-icon name="chevron-down" class="size-4" /></button>
                            <button wire:click="remove({{ $employee->id }})" wire:confirm="Keluarkan {{ $employee->name }} dari bagan? Bawahannya akan naik satu tingkat." class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:text-navy-300 dark:hover:bg-rose-500/10" title="Keluarkan dari bagan" aria-label="Keluarkan dari bagan"><x-icon name="x" class="size-4" /></button>
                        </div>
                    </li>
                @empty
                    <li class="p-12 text-center text-slate-500 dark:text-navy-300">
                        <x-icon name="tree" weight="duotone" class="mx-auto size-12 text-slate-300 dark:text-navy-600" />
                        <p class="mt-3">Bagan masih kosong. Tambahkan pimpinan tertinggi lebih dulu.</p>
                    </li>
                @endforelse
            </ul>
        </div>

        <div class="space-y-6">
            {{-- Tambah ke bagan --}}
            <form wire:submit="add" class="card space-y-4 p-6">
                <h2 class="flex items-center gap-2 font-extrabold text-slate-900 dark:text-white"><x-icon name="plus" class="size-5 text-brand-600 dark:text-brand-400" /> Tambah ke bagan</h2>
                <div>
                    <label class="form-label" for="new-employee">Pegawai</label>
                    <select id="new-employee" wire:model="newEmployeeId" class="form-input">
                        <option value="">Pilih pegawai...</option>
                        @foreach ($available as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }} ({{ \Illuminate\Support\Str::limit($employee->position, 35) }})</option>
                        @endforeach
                    </select>
                    @error('newEmployeeId')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="new-parent">Atasan</label>
                    <select id="new-parent" wire:model="newParentId" class="form-input">
                        <option value="">Puncak bagan (pimpinan tertinggi)</option>
                        @foreach ($inChart as $candidate)
                            <option value="{{ $candidate->id }}">Di bawah: {{ \Illuminate\Support\Str::limit($candidate->position, 45) }}</option>
                        @endforeach
                    </select>
                    @error('newParentId')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary w-full" @disabled($available->isEmpty())>Tambahkan</button>
                @if ($available->isEmpty())
                    <p class="text-xs text-slate-500 dark:text-navy-300">Semua pegawai sudah ada di bagan. Tambah pegawai baru di menu <a href="{{ route('admin.employees') }}" wire:navigate class="font-semibold text-brand-700 dark:text-brand-300">Data Pegawai</a>.</p>
                @endif
            </form>

            {{-- Panduan --}}
            <div class="card p-6 text-sm leading-6 text-slate-600 dark:text-navy-200">
                <h2 class="flex items-center gap-2 font-extrabold text-slate-900 dark:text-white"><x-icon name="clipboard" weight="duotone" class="size-5 text-gold-500" /> Cara mengatur</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5">
                    <li><b>Atasan</b>: pilih dari daftar di setiap baris untuk memindahkan jabatan beserta seluruh bawahannya.</li>
                    <li><b>Panah atas/bawah</b>: atur urutan di antara jabatan yang atasannya sama.</li>
                    <li><b>Tanda silang</b>: keluarkan dari bagan; bawahannya naik satu tingkat.</li>
                    <li>Nama, jabatan, dan foto diubah di menu <a href="{{ route('admin.employees') }}" wire:navigate class="font-semibold text-brand-700 dark:text-brand-300">Data Pegawai</a>.</li>
                    <li>Gambar bagan resmi (opsional) diunggah di <a href="{{ route('admin.settings', ['tab' => 'kepala']) }}" wire:navigate class="font-semibold text-brand-700 dark:text-brand-300">Profil Instansi</a> dan tampil di bawah bagan.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
