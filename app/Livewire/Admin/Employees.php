<?php

namespace App\Livewire\Admin;

use App\Models\Employee;

class Employees extends Resource
{
    public string $title = 'Data Pegawai';

    public string $singular = 'Pegawai';

    public string $description = 'Data seluruh pegawai. Susunan bagan diatur di menu Struktur Organisasi.';

    protected array $searchable = ['name', 'position', 'nip'];

    protected function model(): string
    {
        return Employee::class;
    }

    protected function columns(): array
    {
        return [
            'photo' => ['label' => 'Foto', 'type' => 'avatar'],
            'name' => ['label' => 'Nama', 'sub' => 'position'],
            'nip' => ['label' => 'NIP'],
        ];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nama lengkap & gelar', 'required' => true],
            'position' => ['label' => 'Jabatan', 'required' => true],
            'nip' => ['label' => 'NIP', 'span' => 1],
            'sort_order' => ['label' => 'Urutan', 'type' => 'number', 'span' => 1],
            'photo' => ['label' => 'Foto', 'type' => 'image', 'hint' => 'Rasio 4:5, latar polos.', 'directory' => 'pegawai'],
            'photo_position' => ['label' => 'Posisi foto', 'type' => 'position', 'image' => 'photo', 'default' => Employee::DEFAULT_PHOTO_POSITION],
        ];
    }
}
