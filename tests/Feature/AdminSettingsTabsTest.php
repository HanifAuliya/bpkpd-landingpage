<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tab Profil Instansi berpindah di browser: semua grup isian dirender sekaligus, hanya tab aktif yang tampil.
 */
class AdminSettingsTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    public function test_all_tab_groups_are_rendered_without_a_server_round_trip(): void
    {
        Livewire::test(Settings::class)
            ->assertSeeHtml('x-data="{ tab: $wire.entangle(\'tab\') }"')
            ->assertDontSeeHtml("\$set('tab'")
            ->assertSee(['Nama instansi', 'Visi', 'Nama kepala', 'Alamat']);
    }

    public function test_requested_tab_is_visible_and_others_start_hidden(): void
    {
        $html = Livewire::withQueryParams(['tab' => 'kontak'])->test(Settings::class)->html();

        $this->assertMatchesRegularExpression('/x-show="tab === \'kontak\'"\s+wire:key/', $html);
        $this->assertMatchesRegularExpression('/x-show="tab === \'umum\'"\s+style="display: none"/', $html);
    }

    public function test_tab_with_a_validation_error_is_marked(): void
    {
        Livewire::test(Settings::class)
            ->set('tab', 'kontak')
            ->set('form.nama_dinas', '')
            ->call('save')
            ->assertHasErrors('form.nama_dinas')
            ->assertSeeHtml('title="Ada isian yang perlu diperbaiki"');
    }
}
