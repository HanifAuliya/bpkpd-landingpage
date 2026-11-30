<?php

namespace Tests\Feature;

use App\Livewire\Admin\Structure;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    private function employee(string $position): Employee
    {
        return Employee::where('position', $position)->firstOrFail();
    }

    public function test_public_page_shows_seeded_hierarchy_in_order(): void
    {
        $this->get(route('profil.struktur'))
            ->assertOk()
            ->assertSeeInOrder(['KHAIRIL, S.IP, MM.', 'AHMAD RIZQAN, ST, MS', 'ASMILAWATI, S.Sos', 'NANANG JAMI, SP']);
    }

    public function test_staff_outside_the_chart_is_not_shown(): void
    {
        $this->get(route('profil.struktur'))->assertDontSee('M. MAHDI');
    }

    public function test_admin_page_loads(): void
    {
        $this->get(route('admin.structure'))->assertOk()->assertSee('Susunan bagan');
    }

    public function test_admin_can_add_employee_under_a_parent(): void
    {
        $staff = $this->employee('Pengadministrasi Perkantoran');
        $secretary = $this->employee('Sekretaris');

        Livewire::test(Structure::class)
            ->set('newEmployeeId', $staff->id)
            ->set('newParentId', $secretary->id)
            ->call('add')
            ->assertHasNoErrors();

        $staff->refresh();
        $this->assertTrue($staff->in_structure);
        $this->assertSame($secretary->id, $staff->parent_id);
    }

    public function test_parent_must_already_be_in_the_chart(): void
    {
        $staff = $this->employee('Pengadministrasi Perkantoran');
        $otherStaff = $this->employee('Arsiparis Terampil');

        Livewire::test(Structure::class)
            ->set('newEmployeeId', $staff->id)
            ->set('newParentId', $otherStaff->id)
            ->call('add')
            ->assertHasErrors('newParentId');

        $this->assertFalse($staff->fresh()->in_structure);
    }

    public function test_cannot_move_a_node_under_its_own_descendant(): void
    {
        $head = $this->employee('Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah');
        $subUnit = $this->employee('Kasubbag Umum dan Kepegawaian');

        Livewire::test(Structure::class)->call('setParent', $head->id, (string) $subUnit->id);

        $this->assertNull($head->fresh()->parent_id);
    }

    public function test_moving_a_node_keeps_its_subtree(): void
    {
        $secretary = $this->employee('Sekretaris');
        $taxDivision = $this->employee('Kepala Bidang Pajak dan Retribusi Daerah');
        $generalAffairs = $this->employee('Kasubbag Umum dan Kepegawaian');

        Livewire::test(Structure::class)->call('setParent', $secretary->id, (string) $taxDivision->id);

        $this->assertSame($taxDivision->id, $secretary->fresh()->parent_id);
        $this->assertSame($secretary->id, $generalAffairs->fresh()->parent_id);
    }

    public function test_removing_a_node_promotes_its_children(): void
    {
        $head = $this->employee('Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah');
        $secretary = $this->employee('Sekretaris');
        $generalAffairs = $this->employee('Kasubbag Umum dan Kepegawaian');

        Livewire::test(Structure::class)->call('remove', $secretary->id);

        $this->assertFalse($secretary->fresh()->in_structure);
        $this->assertSame($head->id, $generalAffairs->fresh()->parent_id);
    }

    public function test_siblings_can_be_reordered(): void
    {
        $secretary = $this->employee('Sekretaris');
        $taxDivision = $this->employee('Kepala Bidang Pajak dan Retribusi Daerah');

        Livewire::test(Structure::class)->call('moveDown', $secretary->id);

        $this->assertGreaterThan($taxDivision->fresh()->structure_order, $secretary->fresh()->structure_order);
    }

    public function test_deleting_an_employee_promotes_its_children(): void
    {
        $head = $this->employee('Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah');
        $secretary = $this->employee('Sekretaris');
        $generalAffairs = $this->employee('Kasubbag Umum dan Kepegawaian');

        $secretary->delete();

        $this->assertSame($head->id, $generalAffairs->fresh()->parent_id);
    }
}
