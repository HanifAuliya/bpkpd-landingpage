<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: RefreshDatabase mengosongkan seluruh database. Jika konfigurasi sedang di-cache
     * (php artisan optimize / config:cache), phpunit.xml diabaikan dan tes akan memakai database asli.
     * Hentikan sebelum trait database berjalan, sehingga tidak ada data yang terhapus.
     */
    protected function setUpTraits()
    {
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $connection = config('database.default');
            $database = config("database.connections.{$connection}.database");

            if (! app()->environment('testing') || ($connection === 'sqlite' && $database !== ':memory:')) {
                throw new RuntimeException(
                    "Tes dihentikan: database '{$database}' bukan database tes. "
                    .'Jalankan `php artisan config:clear` (atau `optimize:clear`) lalu ulangi tes.'
                );
            }
        }

        return parent::setUpTraits();
    }
}
