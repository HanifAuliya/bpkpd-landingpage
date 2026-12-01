<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DeployPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Deploy hook untuk hosting tanpa SSH (mis. Hostinger paket biasa), dipanggil workflow "Test & Deploy":
 * status (versi terpasang) → package (ekstrak zip perubahan) → finish (migrasi + cache).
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
            $result = match ($action) {
                'status' => $this->status(),
                'package' => $this->package($request),
                'down' => ['output' => $this->run('down', ['--retry' => 15])],
                'finish' => ['output' => $this->finish()],
                'seed' => ['output' => $this->seed()],
                'up' => ['output' => $this->run('up')],
            };
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            Log::error('Deploy hook gagal', ['action' => $action]);

            return response()->json(['ok' => false, 'action' => $action, 'error' => $e->getMessage()], 500);
        }

        Log::info('Deploy hook dijalankan', ['action' => $action]);

        return response()->json(['ok' => true, 'action' => $action, ...$result]);
    }

    /**
     * Versi yang terpasang di server, agar workflow hanya mengirim file yang berubah.
     *
     * @return array{sha: string|null, composer_lock: string|null}
     */
    private function status(): array
    {
        $state = $this->statePath();
        $lock = $this->basePath().'/composer.lock';

        return [
            'sha' => is_file($state) ? trim((string) file_get_contents($state)) ?: null : null,
            'composer_lock' => is_file($lock) ? hash_file('sha256', $lock) : null,
        ];
    }

    /**
     * Terima zip berisi file yang berubah, ekstrak, lalu catat commit yang kini terpasang.
     *
     * @return array{written: int, skipped: int, sha: string}
     */
    private function package(Request $request): array
    {
        $validated = $request->validate([
            'package' => ['required', 'file', 'mimes:zip'],
            'sha' => ['required', 'regex:/^[0-9a-f]{7,40}$/'],
        ]);

        $result = (new DeployPackage($this->basePath(), $this->publicPath()))
            ->extract($validated['package']->getRealPath());

        File::ensureDirectoryExists(dirname($this->statePath()));
        File::put($this->statePath(), $validated['sha']);
        $this->resetOpcache();

        return ['written' => $result['written'], 'skipped' => count($result['skipped']), 'sha' => $validated['sha']];
    }

    /** Setelah upload: migrasi database, tautan storage, cache ulang, lalu keluar dari mode perawatan. */
    private function finish(): string
    {
        // Upload tidak selalu membuat folder kosong, jadi pastikan struktur storage tersedia.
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

        $output = 'Database: '.config('database.default').' ('.config('database.connections.'.config('database.default').'.database').")\n";
        $output .= $this->run('migrate', ['--force' => true]);

        if (! is_link(public_path('storage')) && ! is_dir(public_path('storage'))) {
            $output .= $this->run('storage:link');
        }

        $output .= $this->run('optimize:clear')
            .$this->run('optimize')
            .$this->run('up');
        $this->resetOpcache();

        return $output;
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

    private function basePath(): string
    {
        return (string) (config('app.deploy_base_path') ?? base_path());
    }

    private function publicPath(): string
    {
        return (string) (config('app.deploy_public_path') ?? public_path());
    }

    private function statePath(): string
    {
        return (string) (config('app.deploy_state_path') ?? storage_path('app/deploy-sha'));
    }

    /** Hosting sering memakai OPcache tanpa cek timestamp; kosongkan agar kode baru langsung dipakai. */
    private function resetOpcache(): void
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }
}
