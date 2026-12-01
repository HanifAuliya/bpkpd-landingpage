{{-- Logo dari CMS (menu Profil), atau logo resmi BPKPD HST bawaan (versi 192 px, ±13 KB; tampil maks. 56 px) --}}
@if (setting('logo'))
    <x-img :path="setting('logo')" :width="480" sizes="56px" eager alt="Logo {{ setting('nama_singkat', 'BPKPD') }}" {{ $attributes->merge(['class' => 'object-contain']) }} />
@else
    <img src="{{ asset('images/logo-bpkpd-192.webp') }}" width="192" height="192" alt="Logo {{ setting('nama_singkat', 'BPKPD') }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@endif
