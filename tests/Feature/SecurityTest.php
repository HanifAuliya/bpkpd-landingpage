<?php

namespace Tests\Feature;

use App\Livewire\Admin\Posts;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Sliders;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Models\Announcement;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // Uji perilaku produksi (aset hasil build), meski `npm run dev` sedang berjalan.
        Vite::useHotFile(storage_path('framework/testing-no-vite-hot'));
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        // Pratinjau "Lihat di website" di CMS memuat halaman situs sendiri dalam iframe.
        $this->assertMatchesRegularExpression("/frame-src 'self'/", $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_post_body_is_sanitized(): void
    {
        $post = Post::create([
            'title' => 'Uji XSS',
            'body' => '<p onclick="steal()">Halo <strong>dunia</strong></p><script>alert(1)</script>'
                .'<img src="x" onerror="alert(2)"><a href="javascript:alert(3)">tautan</a>'
                .'<a href="https://hstkab.go.id" target="_blank">aman</a><iframe src="https://evil.test"></iframe>',
            'is_published' => true,
        ]);

        $body = $post->fresh()->body;
        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('<iframe', $body);
        $this->assertStringContainsString('<strong>dunia</strong>', $body);
        $this->assertStringContainsString('href="https://hstkab.go.id"', $body);
        $this->assertStringContainsString('rel="noopener noreferrer"', $body);

        $this->get(route('berita.show', $post))->assertOk()->assertDontSee('alert(1)', false);
    }

    public function test_announcement_body_is_sanitized(): void
    {
        $item = Announcement::create(['title' => 'Uji', 'body' => '<p>Isi</p><script>alert(1)</script>', 'is_published' => true, 'published_at' => now()]);

        $this->assertSame('<p>Isi</p>', $item->fresh()->body);
    }

    public function test_search_input_is_escaped(): void
    {
        $this->get('/berita?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_login_is_throttled_per_ip_across_accounts(): void
    {
        foreach (range(1, 20) as $attempt) {
            Livewire::test(Login::class)->set('email', "tebak{$attempt}@example.com")->set('password', 'salah')->call('login');
        }

        Livewire::test(Login::class)
            ->set('email', 'admin@bpkpd.test')->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest();
    }

    public function test_reseeding_does_not_reset_admin_password(): void
    {
        $admin = User::first();
        $admin->update(['password' => 'rahasia-baru-123']);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('rahasia-baru-123', $admin->fresh()->password));
    }

    public function test_livewire_admin_actions_require_login(): void
    {
        $this->get(route('admin.posts'))->assertRedirect(route('login'));
        $this->get(route('admin.structure'))->assertRedirect(route('login'));
    }

    public function test_remove_file_only_accepts_file_fields(): void
    {
        $this->actingAs($admin = User::first());

        Livewire::test(Users::class)->call('edit', $admin->id)->call('removeFile', 'password')->assertForbidden();

        $this->assertNotNull($admin->fresh()->password);
    }

    public function test_editing_id_cannot_be_changed_from_the_browser(): void
    {
        $this->actingAs(User::first());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Posts::class)->set('editingId', Post::first()->id);
    }

    public function test_settings_ignore_injected_image_keys(): void
    {
        $this->actingAs(User::first());

        Livewire::test(Settings::class)
            ->set('form.logo', '../../database/database.sqlite')
            ->set('form.kunci_asing', 'x')
            ->call('save')
            ->assertHasNoErrors();

        Setting::flushCache();
        $this->assertNull(setting('logo'));
        $this->assertNull(setting('kunci_asing'));
    }

    public function test_slider_button_url_rejects_javascript_scheme(): void
    {
        $this->actingAs(User::first());

        Livewire::test(Sliders::class)
            ->call('create')
            ->set('form.title', 'Uji')
            ->set('form.button_url', 'javascript:alert(document.cookie)')
            ->call('save')
            ->assertHasErrors('form.button_url');

        Livewire::test(Sliders::class)
            ->call('create')
            ->set('form.title', 'Uji aman')
            ->set('form.button_url', '/layanan')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_home_never_renders_an_unsafe_slider_link(): void
    {
        Slider::query()->update(['button_url' => 'javascript:alert(1)']);

        $this->get('/')->assertOk()->assertDontSee('javascript:alert(1)', false);
    }
}
