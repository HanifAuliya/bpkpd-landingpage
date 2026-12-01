<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Deploy hook untuk hosting tanpa SSH (mis. Hostinger paket biasa).
 * Dipanggil workflow GitHub Actions setelah upload FTP untuk menjalankan perintah artisan.
 *
 * Keamanan: hanya POST, wajib header X-Deploy-Token yang cocok dengan DEPLOY_TOKEN (min. 32 karakter),
 * dan menjawab 404 bila token tidak diatur atau salah (tidak membocorkan keberadaannya). Route ini berjalan
 * tanpa grup middleware web karena tabel sesi/cache belum ada sebelum migrasi pertama.
 */
class DeployHookController extends Controller
{
    public function __invoke(Request $request, string $action): JsonResponse
    {
        $expected = (string) config('app.deploy_token');
        abort_if(strlen($expected) < 32, 404);
        abort_unless(hash_equals($expected, (string) $request->header('X-Deploy-Token')), 404);

        set_time_limit(300);

        try {
            $output = match ($action) {
                'down' => $this->run('down', ['--retry' => 15]),
                'finish' => $this->finish(),
                'seed' => $this->seed(),
                'up' => $this->run('up'),
            };
        } catch (Throwable $e) {
            report($e);
            Log::error('Deploy hook gagal', ['action' => $action]);

            return response()->json(['ok' => false, 'action' => $action, 'error' => $e->getMessage()], 500);
        }

        Log::info('Deploy hook dijalankan', ['action' => $action]);

        return response()->json(['ok' => true, 'action' => $action, 'output' => $output]);
    }

    /** Setelah upload: migrasi database, tautan storage, cache ulang, lalu keluar dari mode perawatan. */
    private function finish(): string
    {
        // Upload FTP tidak membuat folder kosong, jadi pastikan struktur storage tersedia.
        foreach (['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            File::ensureDirectoryExists(storage_path($directory));
        }

        // Untuk SQLite, buat file database bila belum ada (migrate tidak membuatnya secara non-interaktif).
        if (config('database.default') === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');
            if ($database !== ':memory:' && ! file_exists($database)) {
                File::ensureDirectoryExists(dirname($database));
                File::put($database, '');
            }
        }

        $output = $this->run('migrate', ['--force' => true]);

        if (! is_link(public_path('storage')) && ! is_dir(public_path('storage'))) {
            $output .= $this->run('storage:link');
        }

        return $output
            .$this->run('optimize:clear')
            .$this->run('optimize')
            .$this->run('up');
    }

    /** Isi data awal hanya sekali, saat database masih kosong (seeder menimpa sebagian tabel). */
    private function seed(): string
    {
        if (User::query()->exists()) {
            return 'Dilewati: database sudah berisi data.';
        }

        return $this->run('db:seed', ['--force' => true]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function run(string $command, array $parameters = []): string
    {
        Artisan::call($command, $parameters);

        return "$ php artisan {$command}\n".trim(Artisan::output())."\n";
    }
}
