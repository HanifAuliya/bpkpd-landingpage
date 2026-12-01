<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Models\PageVisit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VisitorAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_page_visit_is_recorded_without_storing_the_ip(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Referer' => 'https://www.google.com/search?q=bpkpd'])
            ->get('/layanan')->assertOk();

        $visit = PageVisit::sole();
        $this->assertSame('/layanan', $visit->path);
        $this->assertSame('layanan', $visit->route_name);
        $this->assertSame('google.com', $visit->referrer_host);
        $this->assertSame('desktop', $visit->device);
        $this->assertSame(64, strlen($visit->visitor_hash));
        $this->assertStringNotContainsString('127.0.0.1', json_encode($visit->getAttributes()));
    }

    public function test_internal_navigation_has_no_referrer_host(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Referer' => url('/profil')])->get('/berita');

        $this->assertNull(PageVisit::sole()->referrer_host);
    }

    public function test_admin_pages_logged_in_users_bots_and_errors_are_not_recorded(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->get('/');
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/admin/login');
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/halaman-tidak-ada');
        $this->actingAs(User::first())->withHeaders(['User-Agent' => self::BROWSER])->get('/');

        $this->assertSame(0, PageVisit::count());
    }

    public function test_same_visitor_counts_once_per_day(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/');
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/profil');

        $this->assertSame(2, PageVisit::count());
        $this->assertSame(1, PageVisit::distinct('visitor_hash')->count('visitor_hash'));
    }

    public function test_rapid_refreshes_are_counted_once(): void
    {
        foreach (range(1, 5) as $refresh) {
            $this->withHeaders(['User-Agent' => self::BROWSER])->get('/');
        }
        $this->assertSame(1, PageVisit::count());

        $this->travel(11)->seconds();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/');
        $this->assertSame(2, PageVisit::count());
    }

    public function test_mobile_device_is_detected(): void
    {
        $this->assertSame('mobile', PageVisit::deviceFrom('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36'));
        $this->assertSame('tablet', PageVisit::deviceFrom('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
    }

    public function test_dashboard_shows_visitor_numbers(): void
    {
        PageVisit::factory()->count(3)->create(['path' => '/layanan', 'route_name' => 'layanan', 'visitor_hash' => str_repeat('a', 64)]);
        PageVisit::factory()->create(['visitor_hash' => str_repeat('b', 64), 'referrer_host' => 'google.com']);
        PageVisit::factory()->create(['visitor_hash' => str_repeat('c', 64), 'created_at' => now()->subDays(40)]);

        $this->actingAs(User::first());
        $component = Livewire::test(Dashboard::class)->assertSee('Analisis pengunjung')->assertSee('google.com');
        $analytics = $component->viewData('analytics');

        $this->assertSame(2, $analytics['today']['visitors']);
        $this->assertSame(4, $analytics['today']['views']);
        $this->assertSame('Layanan', $analytics['pages']->first()['label']);

        $component->call('setRange', 90);
        $this->assertSame(3, $component->viewData('analytics')['totals']['visitors']);
    }

    public function test_invalid_range_falls_back_to_thirty_days(): void
    {
        $this->actingAs(User::first());

        Livewire::test(Dashboard::class)->call('setRange', 9999)->assertSet('range', 30);
    }

    public function test_visits_older_than_a_year_are_prunable(): void
    {
        PageVisit::factory()->create(['created_at' => now()->subYears(2)]);
        PageVisit::factory()->create();

        $this->artisan('model:prune', ['--model' => [PageVisit::class]])->assertSuccessful();

        $this->assertSame(1, PageVisit::count());
    }
}
