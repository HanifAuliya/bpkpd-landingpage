@props(['employee', 'variant' => 'member'])
{{-- Kartu jabatan di bagan. variant: root (pimpinan), unit (tingkat 2), member (tingkat 3 ke bawah) --}}
@php
    $styles = [
        'root' => ['card' => 'w-full max-w-sm flex-col border-t-4 border-gold-400 bg-navy-900 p-6 text-center text-white shadow-2xl shadow-navy-900/20 dark:ring-1 dark:ring-white/10', 'avatar' => 'size-20 bg-white/10 text-2xl text-gold-300 ring-4 ring-white/10', 'position' => 'text-gold-300', 'name' => 'text-lg text-white'],
        'unit' => ['card' => 'w-full flex-col border-t-4 border-brand-600 bg-white p-5 text-center shadow-lg shadow-navy-900/5 dark:border-brand-500 dark:bg-navy-900 dark:ring-1 dark:ring-white/10', 'avatar' => 'size-16 bg-brand-50 text-lg text-brand-700 ring-4 ring-brand-50 dark:bg-brand-950 dark:text-brand-300 dark:ring-brand-950', 'position' => 'text-brand-700 dark:text-brand-300', 'name' => 'text-navy-900 dark:text-white'],
        'member' => ['card' => 'w-full items-center gap-3 border border-slate-200 bg-white p-3 text-left shadow-sm dark:border-navy-800 dark:bg-navy-900', 'avatar' => 'size-11 shrink-0 bg-slate-100 text-sm text-navy-700 dark:bg-navy-800 dark:text-navy-100', 'position' => 'text-brand-700 dark:text-brand-300', 'name' => 'text-sm text-navy-900 dark:text-white'],
    ][$variant];
@endphp
<div {{ $attributes->class(['relative flex rounded-2xl', $styles['card']]) }}>
    <span @class(['grid place-items-center overflow-hidden rounded-full font-extrabold', $styles['avatar'], 'mx-auto' => $variant !== 'member'])>
        @if ($employee->photo)
            <img src="{{ media($employee->photo) }}" alt="{{ $employee->name }}" loading="lazy" class="size-full object-cover" style="object-position: {{ $employee->photoPosition() }}">
        @else
            {{ $employee->initials() }}
        @endif
    </span>
    <div @class(['min-w-0', 'mt-4' => $variant !== 'member'])>
        <p @class(['font-bold uppercase leading-snug tracking-[0.08em]', $styles['position'], 'text-[11px]' => $variant !== 'root', 'text-xs' => $variant === 'root'])>{{ $employee->position }}</p>
        <p @class(['mt-1 font-extrabold leading-snug', $styles['name']])>{{ $employee->name }}</p>
    </div>
</div>
