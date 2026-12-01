<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan kunjungan halaman publik untuk analisis di dashboard.
 * Alamat IP tidak disimpan; pengunjung unik dihitung dari hash harian (IP + browser + tanggal + APP_KEY).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->string('route_name', 100)->nullable();
            $table->string('referrer_host', 150)->nullable();
            $table->string('device', 10);
            $table->char('visitor_hash', 64);
            $table->timestamp('created_at')->index();
            $table->index(['created_at', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
