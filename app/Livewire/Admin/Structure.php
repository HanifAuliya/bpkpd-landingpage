<?php

namespace App\Livewire\Admin;

use App\Models\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pengaturan bagan struktur organisasi: siapa yang tampil, siapa atasannya, dan urutannya.
 */
#[Layout('components.layouts.admin')]
#[Title('Struktur Organisasi')]
class Structure extends Component
{
    public ?int $newEmployeeId = null;

    public ?int $newParentId = null;

    public function add(): void
    {
        $this->validate([
            'newEmployeeId' => ['required', 'integer', 'exists:employees,id'],
            'newParentId' => ['nullable', 'integer', 'exists:employees,id'],
        ], [], ['newEmployeeId' => 'pegawai', 'newParentId' => 'atasan']);

        $employee = Employee::findOrFail($this->newEmployeeId);
        $parentId = $this->newParentId ?: null;

        if ($parentId && ! Employee::whereKey($parentId)->where('in_structure', true)->exists()) {
            $this->addError('newParentId', 'Atasan harus sudah ada di bagan.');

            return;
        }

        $employee->update([
            'in_structure' => true,
            'parent_id' => $parentId,
            'structure_order' => (Employee::where('in_structure', true)->max('structure_order') ?? 0) + 1,
        ]);

        $this->reset(['newEmployeeId', 'newParentId']);
        $this->dispatch('toast', message: $employee->name.' ditambahkan ke bagan.');
    }

    public function setParent(int $id, ?string $parentId = null): void
    {
        $employee = Employee::where('in_structure', true)->findOrFail($id);
        $parentId = $parentId ? (int) $parentId : null;

        if ($parentId !== null) {
            $parentInStructure = Employee::whereKey($parentId)->where('in_structure', true)->exists();
            if (! $parentInStructure || $employee->isSelfOrDescendant($parentId)) {
                $this->dispatch('toast', message: 'Atasan tidak valid: tidak boleh diri sendiri atau bawahannya.', type: 'error');

                return;
            }
        }

        $employee->update([
            'parent_id' => $parentId,
            'structure_order' => (Employee::where('in_structure', true)->max('structure_order') ?? 0) + 1,
        ]);
        $this->dispatch('toast', message: 'Atasan '.$employee->name.' diperbarui.');
    }

    public function moveUp(int $id): void
    {
        $this->swapWithSibling($id, '<', 'desc');
    }

    public function moveDown(int $id): void
    {
        $this->swapWithSibling($id, '>', 'asc');
    }

    public function remove(int $id): void
    {
        $employee = Employee::where('in_structure', true)->findOrFail($id);

        Employee::where('parent_id', $employee->id)->update(['parent_id' => $employee->parent_id]);
        $employee->update(['in_structure' => false, 'parent_id' => null]);

        $this->dispatch('toast', message: $employee->name.' dikeluarkan dari bagan.');
    }

    /** Tukar urutan dengan rekan selevel (atasan yang sama) terdekat. */
    protected function swapWithSibling(int $id, string $operator, string $direction): void
    {
        $employee = Employee::where('in_structure', true)->findOrFail($id);
        $this->normalizeSiblingOrder($employee->parent_id);
        $employee->refresh();

        $sibling = Employee::where('in_structure', true)
            ->where('parent_id', $employee->parent_id)
            ->where('structure_order', $operator, $employee->structure_order)
            ->orderBy('structure_order', $direction)
            ->first();

        if ($sibling) {
            [$a, $b] = [$employee->structure_order, $sibling->structure_order];
            $employee->update(['structure_order' => $b]);
            $sibling->update(['structure_order' => $a]);
        }
    }

    /** Pastikan rekan selevel punya urutan unik (1, 2, 3, ...) sebelum ditukar. */
    protected function normalizeSiblingOrder(?int $parentId): void
    {
        Employee::inStructure()->where('parent_id', $parentId)->get()
            ->each(fn (Employee $sibling, int $index) => $sibling->update(['structure_order' => $index + 1]));
    }

    /**
     * Urutkan bagan menjadi daftar bertingkat (depth-first) untuk ditampilkan sebagai outline.
     *
     * `excluded` berisi ID diri sendiri dan semua bawahannya, yang tidak boleh dipilih sebagai atasan.
     *
     * @return Collection<int, array{employee: Employee, depth: int, isFirst: bool, isLast: bool, excluded: array<int, int>}>
     */
    protected function outline(): Collection
    {
        ['roots' => $roots, 'children' => $children] = Employee::structureTree();
        $rows = collect();

        $descendants = function (int $id) use (&$descendants, $children): array {
            return $children->get($id, collect())
                ->flatMap(fn (Employee $child): array => [$child->id, ...$descendants($child->id)])
                ->all();
        };

        $walk = function (Collection $nodes, int $depth) use (&$walk, &$rows, $children, $descendants): void {
            foreach ($nodes->values() as $index => $node) {
                $rows->push([
                    'employee' => $node,
                    'depth' => $depth,
                    'isFirst' => $index === 0,
                    'isLast' => $index === $nodes->count() - 1,
                    'excluded' => [$node->id, ...$descendants($node->id)],
                ]);
                $walk($children->get($node->id, collect()), $depth + 1);
            }
        };
        $walk($roots, 0);

        return $rows;
    }

    public function render(): View
    {
        $outline = $this->outline();
        $inChart = $outline->pluck('employee');

        return view('livewire.admin.structure', [
            'outline' => $outline,
            'inChart' => $inChart,
            'available' => Employee::where('in_structure', false)->orderBy('sort_order')->get(),
        ]);
    }
}
