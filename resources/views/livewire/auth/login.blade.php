<div class="relative isolate grid min-h-screen overflow-hidden lg:grid-cols-2">
    <img src="{{ asset('images/gedung-bpkpd.jpg') }}" alt="" class="absolute inset-0 -z-20 size-full animate-kenburns object-cover object-[62%_center] opacity-40">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy-950 via-navy-950/90 to-navy-950/60"></div>
    <div class="bg-lines absolute inset-0 -z-10"></div>
    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-brand-500 via-brand-400 to-gold-400"></div>

    <div class="relative hidden flex-col justify-between p-12 text-white lg:flex">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <x-logo class="size-12" />
            <span class="leading-tight">
                <span class="block text-lg font-extrabold">{{ setting('nama_singkat') }}</span>
                <span class="block text-xs text-navy-300">{{ setting('daerah') }}</span>
            </span>
        </a>
        <div>
            <p class="flex items-center gap-3 text-xs font-bold uppercase tracking-[0.25em] text-gold-300"><span class="h-px w-10 bg-gold-400"></span>Content Management System</p>
            <h1 class="mt-5 max-w-lg text-5xl font-extrabold leading-[1.1] tracking-tight">Kelola website resmi {{ setting('nama_singkat') }} dari satu tempat.</h1>
            <p class="mt-5 max-w-md text-lg text-navy-200">{{ setting('nama_dinas') }} {{ setting('daerah') }}</p>
        </div>
        <p class="text-sm text-navy-400">&copy; {{ date('Y') }} {{ setting('nama_singkat') }} {{ setting('daerah') }}</p>
    </div>

    <div class="relative flex items-center justify-center p-6">
        <x-theme-toggle class="absolute right-6 top-6 !border-white/15 !text-white hover:!bg-white/10" />
        <div class="w-full max-w-md rounded-[2rem] bg-white p-8 shadow-2xl sm:p-10 dark:bg-navy-900 dark:ring-1 dark:ring-white/10">
            <x-logo class="size-14 lg:hidden" />
            <p class="mt-5 text-xs font-bold uppercase tracking-[0.2em] text-brand-700 lg:mt-0 dark:text-brand-300">Panel Admin</p>
            <h2 class="mt-2 text-2xl font-extrabold text-navy-900 dark:text-white">Masuk ke CMS</h2>
            <p class="mt-1 text-slate-500 dark:text-navy-300">Gunakan akun admin Anda.</p>

            <form wire:submit="login" class="mt-8 space-y-5">
                <div>
                    <label class="form-label" for="email">Email</label>
                    <div class="relative">
                        <x-icon name="mail" class="absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
                        <input id="email" type="email" wire:model="email" class="form-input !py-3 !pl-11" autocomplete="username" autofocus>
                    </div>
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div x-data="{ show: false }">
                    <label class="form-label" for="password">Password</label>
                    <div class="relative">
                        <x-icon name="shield" class="absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
                        <input id="password" :type="show ? 'text' : 'password'" wire:model="password" class="form-input !py-3 !pl-11 !pr-12" autocomplete="current-password">
                        <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-navy-100" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"><x-icon name="eye" class="size-5" /></button>
                    </div>
                    @error('password')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-navy-200">
                    <input type="checkbox" wire:model="remember" class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 dark:border-navy-600 dark:bg-navy-800"> Ingat saya
                </label>
                <button type="submit" class="btn-primary w-full !py-3.5" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">Memeriksa...</span>
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>
            <a href="{{ route('home') }}" class="mt-8 flex items-center justify-center gap-2 text-sm font-semibold text-slate-500 hover:text-brand-700 dark:text-navy-300 dark:hover:text-brand-300"><x-icon name="chevron-left" class="size-4" /> Kembali ke website</a>
        </div>
    </div>
</div>
