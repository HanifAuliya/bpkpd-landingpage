<?php

namespace Tests\Feature;

use App\Livewire\Admin\Posts;
use App\Livewire\Admin\Settings;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Isian judul/nama di CMS: kotak teks yang meninggi mengikuti isi, dan tetap satu paragraf saat disimpan.
 */
class CmsTextFieldTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    public function test_title_uses_the_growing_text_field_with_a_counter(): void
    {
        $html = Livewire::test(Posts::class)->call('create')->html();

        $this->assertStringContainsString('x-data="autoGrow(255)"', $html);
        $this->assertMatchesRegularExpression('/<textarea\s+id="f-title"\s+wire:model="form\.title"/', $html);
    }

    public function test_line_breaks_in_titles_become_spaces_when_saved(): void
    {
        Livewire::test(Posts::class)
            ->call('create')
            ->set('form.title', "Sosialisasi pajak daerah\r\n  secara online")
            ->set('form.body', '<p>Isi berita.</p>')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('posts', ['title' => 'Sosialisasi pajak daerah secara online']);
        $this->assertSame(1, Post::where('title', 'like', '%online')->count());
    }

    public function test_long_institution_name_is_kept_on_one_line(): void
    {
        Livewire::test(Settings::class)
            ->set('form.nama_dinas', "Badan Pengelolaan Keuangan\nDan Pendapatan Daerah")
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Badan Pengelolaan Keuangan Dan Pendapatan Daerah', setting('nama_dinas'));
    }
}
