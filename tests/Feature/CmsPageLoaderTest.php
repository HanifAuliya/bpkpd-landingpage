<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Layar memuat di CMS tampil sekali saja: di halaman pertama setelah login, tidak di halaman login,
 * refresh, atau halaman CMS berikutnya.
 */
class CmsPageLoaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_no_page_loader(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('class="page-loader"', false)
            ->assertSee('<html lang="id" class="is-loaded loader-skip">', false);
    }

    public function test_loader_shows_once_right_after_login(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-panjang-123']);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'rahasia-panjang-123')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        // Akhir request login: data flash berpindah ke request berikutnya (seperti di browser).
        $this->assertTrue(session('show_page_loader'));
        session()->ageFlashData();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('class="page-loader"', false)
            ->assertSee('data-loader-force', false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('class="page-loader"', false)
            ->assertSee('class="is-loaded loader-skip"', false);
    }
}
