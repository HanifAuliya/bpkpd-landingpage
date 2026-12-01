<?php

namespace Tests\Feature;

use App\Livewire\Admin\Employees;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeePhotoPositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    public function test_admin_can_set_photo_focal_point(): void
    {
        $employee = Employee::where('position', 'Sekretaris')->firstOrFail();

        Livewire::test(Employees::class)
            ->call('edit', $employee->id)
            ->set('uploads.photo', UploadedFile::fake()->image('foto.jpg', 400, 500))
            ->set('form.photo_position', '35% 10%')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('35% 10%', $employee->fresh()->photo_position);
    }

    public function test_new_upload_preview_prefers_the_local_browser_preview(): void
    {
        Livewire::test(Employees::class)
            ->call('create')
            ->set('uploads.photo', UploadedFile::fake()->image('foto.png', 400, 500))
            ->assertSeeHtml('x-bind:src="$store.uploadPreviews[')
            ->assertSeeHtml('File baru, belum disimpan');
    }

    public function test_invalid_photo_position_is_rejected(): void
    {
        $employee = Employee::first();

        Livewire::test(Employees::class)
            ->call('edit', $employee->id)
            ->set('form.photo_position', 'center; background: url(https://evil.test)')
            ->call('save')
            ->assertHasErrors('form.photo_position');
    }

    public function test_new_employee_gets_default_position(): void
    {
        Livewire::test(Employees::class)
            ->call('create')
            ->assertSet('form.photo_position', Employee::DEFAULT_PHOTO_POSITION);
    }

    public function test_public_pages_use_the_focal_point(): void
    {
        $employee = Employee::where('position', 'Sekretaris')->firstOrFail();
        $employee->update(['photo' => 'pegawai/sekretaris.jpg', 'photo_position' => '30% 15%']);

        $this->get(route('profil.pegawai'))->assertOk()->assertSee('object-position: 30% 15%', false);
        $this->get(route('profil.struktur'))->assertOk()->assertSee('object-position: 30% 15%', false);
    }

    public function test_stored_invalid_value_falls_back_to_default(): void
    {
        $employee = new Employee(['photo_position' => 'red; display:none']);

        $this->assertSame(Employee::DEFAULT_PHOTO_POSITION, $employee->photoPosition());
    }
}
