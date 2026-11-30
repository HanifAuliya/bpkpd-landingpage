<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bagan struktur organisasi diatur dari CMS: setiap pegawai bisa punya atasan,
 * ditandai tampil di bagan, dan punya urutan sendiri di antara rekan selevel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('employees')->nullOnDelete();
            $table->boolean('in_structure')->default(false)->after('sort_order');
            $table->unsignedInteger('structure_order')->default(0)->after('in_structure');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['in_structure', 'structure_order']);
        });
    }
};
