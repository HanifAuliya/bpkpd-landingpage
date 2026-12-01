<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Employee extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['in_structure' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Bawahan langsung naik ke atasan pegawai yang dihapus, supaya bagan tidak terputus.
        static::deleting(function (Employee $employee): void {
            static::where('parent_id', $employee->id)->update(['parent_id' => $employee->parent_id]);
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Pegawai yang tampil di bagan, urut sesuai pengaturan bagan. */
    public function scopeInStructure(Builder $query): Builder
    {
        return $query->where('in_structure', true)->orderBy('structure_order')->orderBy('id');
    }

    /**
     * Cek apakah $candidateId adalah pegawai ini sendiri atau salah satu bawahannya (langsung/tidak langsung).
     * Dipakai untuk mencegah bagan berputar (A atasan B, B atasan A).
     */
    public function isSelfOrDescendant(int $candidateId): bool
    {
        $seen = [];
        $current = static::find($candidateId);
        while ($current && ! in_array($current->id, $seen, true)) {
            if ($current->id === $this->id) {
                return true;
            }
            $seen[] = $current->id;
            $current = $current->parent_id ? static::find($current->parent_id) : null;
        }

        return false;
    }

    /**
     * Susun pegawai di bagan menjadi pohon: akar beserta peta bawahan per atasan.
     *
     * @return array{roots: Collection<int, Employee>, children: Collection<int, Collection<int, Employee>>}
     */
    public static function structureTree(): array
    {
        $nodes = static::inStructure()->get();
        $ids = $nodes->pluck('id');

        return [
            'roots' => $nodes->filter(fn (Employee $e): bool => ! $e->parent_id || ! $ids->contains($e->parent_id))->values(),
            'children' => $nodes->filter(fn (Employee $e): bool => $e->parent_id && $ids->contains($e->parent_id))->groupBy('parent_id'),
        ];
    }

    /** Titik fokus bawaan: tengah, agak ke atas (umumnya posisi wajah pada pas foto). */
    public const DEFAULT_PHOTO_POSITION = '50% 20%';

    /** Pola nilai titik fokus yang sah: "x% y%" dengan x, y 0–100. */
    public const PHOTO_POSITION_PATTERN = '/^(100|[1-9]?\d)% (100|[1-9]?\d)%$/';

    /** Nilai CSS object-position yang aman dipakai di atribut style. */
    public function photoPosition(): string
    {
        return preg_match(self::PHOTO_POSITION_PATTERN, (string) $this->photo_position)
            ? $this->photo_position
            : self::DEFAULT_PHOTO_POSITION;
    }

    /** Inisial nama untuk avatar tanpa foto. */
    public function initials(): string
    {
        return collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', strtok($this->name, ','))))
            ->filter()->take(2)->map(fn (string $word): string => $word[0])->join('');
    }
}
