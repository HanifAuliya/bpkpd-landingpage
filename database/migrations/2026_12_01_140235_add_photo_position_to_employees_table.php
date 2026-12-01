<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik fokus foto pegawai ("x% y%") agar wajah tetap terlihat saat foto dipotong
 * menjadi kartu 4:5 maupun avatar bulat di bagan struktur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('photo_position', 20)->nullable()->after('photo');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('photo_position');
        });
    }
};
