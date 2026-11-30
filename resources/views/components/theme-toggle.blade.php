{{-- Tombol ganti mode terang/gelap --}}
<button type="button" x-data @click="$store.theme.toggle()"
        :aria-label="$store.theme.dark ? 'Gunakan mode terang' : 'Gunakan mode gelap'"
        :title="$store.theme.dark ? 'Mode terang' : 'Mode gelap'"
        {{ $attributes->merge(['class' => 'grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-100 dark:border-navy-700 dark:text-gold-300 dark:hover:bg-navy-800']) }}>
    <x-icon name="moon" weight="duotone" class="size-5" x-show="!$store.theme.dark" />
    <x-icon name="sun" weight="duotone" class="size-5" x-show="$store.theme.dark" x-cloak />
</button>
