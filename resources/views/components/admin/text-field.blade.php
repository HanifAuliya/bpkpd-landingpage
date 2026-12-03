@props(['model', 'id' => null, 'max' => 255])
{{--
    Isian teks satu paragraf (judul, nama, subjudul) yang meninggi mengikuti isinya, sehingga teks panjang
    tetap terbaca utuh. Enter tidak membuat baris baru; baris baru dari teks yang ditempel menjadi spasi.
--}}
<div x-data="autoGrow({{ (int) $max }})">
    <textarea @if ($id) id="{{ $id }}" @endif wire:model="{{ $model }}" x-ref="field" rows="1" maxlength="{{ (int) $max }}"
              @input="fit()" @beforeinput="blockLineBreak($event)" @paste="pastePlain($event)" @keydown.enter.prevent
              {{ $attributes->merge(['class' => 'form-input block min-h-[2.75rem] resize-none overflow-hidden leading-relaxed']) }}></textarea>
    <p class="mt-1 text-right text-[11px] tabular-nums" :class="length > max * 0.9 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400 dark:text-navy-400'">
        <span x-text="length"></span>/{{ (int) $max }}
    </p>
</div>
