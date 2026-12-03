<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('components.layouts.auth')]
#[Title('Masuk')]
class Login extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate();

        // Batas per akun+IP (5x/menit) dan per IP untuk semua akun (20x/10 menit), mencegah tebak password massal.
        $key = Str::lower($this->email).'|'.request()->ip();
        $ipKey = 'login-ip|'.request()->ip();
        foreach ([[$key, 5], [$ipKey, 20]] as [$limiterKey, $maxAttempts]) {
            if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
                $this->addError('email', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($limiterKey).' detik.');

                return;
            }
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 600);
            $this->addError('email', 'Email atau password salah.');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();
        // Layar memuat CMS tampil sekali saja: di halaman pertama setelah login.
        session()->flash('show_page_loader', true);

        return $this->redirectIntended(route('admin.dashboard'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
