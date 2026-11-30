<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

/**
 * Susunan awal bagan struktur organisasi berdasarkan jabatan pegawai.
 * Hanya dijalankan bila bagan masih kosong; setelah itu diatur lewat CMS (menu Struktur Organisasi).
 */
class StrukturOrganisasiSeeder extends Seeder
{
    /**
     * Jabatan => jabatan atasan (null = puncak bagan). Urutan array menentukan urutan di bagan.
     *
     * @var array<string, string|null>
     */
    private const HIERARCHY = [
        'Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah' => null,
        'Sekretaris' => 'Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah',
        'Kepala Bidang Pajak dan Retribusi Daerah' => 'Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah',
        'Kepala Bidang Pembinaan, Pengembangan, dan Pengendalian Pajak dan Retribusi Daerah' => 'Kepala Badan Pengelolaan Keuangan dan Pendapatan Daerah',
        'Kasubbag Umum dan Kepegawaian' => 'Sekretaris',
        'Kepala Sub Bidang Pajak Daerah' => 'Kepala Bidang Pajak dan Retribusi Daerah',
        'Kepala Sub Bidang Retribusi Daerah' => 'Kepala Bidang Pajak dan Retribusi Daerah',
        'Kepala Sub Bidang Penetapan PBB dan BPHTB' => 'Kepala Bidang Pajak dan Retribusi Daerah',
        'Kepala Sub Bidang Penagihan dan Pelaporan PBB' => 'Kepala Bidang Pajak dan Retribusi Daerah',
        'Kepala Sub Bidang Pengembangan Pajak dan Retribusi Daerah' => 'Kepala Bidang Pembinaan, Pengembangan, dan Pengendalian Pajak dan Retribusi Daerah',
        'Kepala Sub Bidang Pengendalian dan Pengaduan Pajak dan Retribusi Daerah' => 'Kepala Bidang Pembinaan, Pengembangan, dan Pengendalian Pajak dan Retribusi Daerah',
    ];

    public function run(): void
    {
        if (Employee::where('in_structure', true)->exists()) {
            return;
        }

        $order = 0;
        foreach (self::HIERARCHY as $position => $parentPosition) {
            $employee = Employee::where('position', $position)->first();
            if (! $employee) {
                continue;
            }

            $parent = $parentPosition ? Employee::where('position', $parentPosition)->where('in_structure', true)->first() : null;
            $employee->update([
                'in_structure' => true,
                'parent_id' => $parent?->id,
                'structure_order' => ++$order,
            ]);
        }
    }
}
