{{-- Logo dari CMS (menu Profil), atau logo resmi BPKPD HST bawaan --}}
<img src="{{ media(setting('logo'), asset('images/logo-bpkpd.png')) }}" alt="Logo {{ setting('nama_singkat', 'BPKPD') }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
