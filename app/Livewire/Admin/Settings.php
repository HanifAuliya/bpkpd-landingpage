<?php

namespace App\Livewire\Admin;

use App\Models\Message;
use App\Models\Setting;
use App\Notifications\NewContactMessage;
use App\Support\ImageVariants;
use Closure;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.admin')]
#[Title('Profil Instansi')]
class Settings extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'umum';

    public array $form = [];

    public array $uploads = [];

    public const TEXT_KEYS = [
        'nama_dinas', 'nama_singkat', 'daerah', 'tagline', 'deskripsi',
        'visi', 'misi', 'tugas', 'fungsi',
        'kepala_nama', 'kepala_jabatan', 'sambutan',
        'alamat', 'email', 'telepon', 'jam_layanan', 'maps_query', 'email_notifikasi',
    ];

    public const IMAGE_KEYS = ['logo', 'kepala_foto', 'struktur_image'];

    /** Isian satu paragraf (tampil sebagai kotak teks yang meninggi mengikuti isi). */
    public const SINGLE_LINE_KEYS = ['nama_dinas', 'nama_singkat', 'daerah', 'tagline', 'kepala_nama', 'kepala_jabatan', 'telepon', 'maps_query'];

    public function mount(): void
    {
        foreach (self::TEXT_KEYS as $key) {
            $this->form[$key] = (string) setting($key, '');
        }
    }

    public function tabs(): array
    {
        return [
            'umum' => ['Identitas', 'building'],
            'visi' => ['Visi, Misi, Tugas & Fungsi', 'target'],
            'kepala' => ['Pimpinan & Struktur', 'user'],
            'kontak' => ['Kontak', 'map-pin'],
        ];
    }

    public function save(): void
    {
        $this->validate([
            'form.nama_dinas' => 'required|string|max:200',
            'form.nama_singkat' => 'required|string|max:30',
            'form.email' => 'nullable|email',
            'form.email_notifikasi' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail): void {
                foreach (preg_split('/[\s,;]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) as $email) {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $fail("Alamat email \"{$email}\" tidak valid.");
                    }
                }
            }],
            'form.*' => 'nullable|string|max:20000',
            'uploads.*' => 'nullable|image|max:'.ImageVariants::MAX_UPLOAD_KB,
        ], [], ['form.nama_dinas' => 'nama instansi', 'form.nama_singkat' => 'nama singkat', 'form.email_notifikasi' => 'email notifikasi']);

        // Hanya kunci teks yang dikenal; kunci lain (mis. path gambar) tidak boleh disuntikkan dari browser.
        $values = array_intersect_key($this->form, array_flip(self::TEXT_KEYS));
        // Isian satu paragraf: baris baru dari teks yang ditempel menjadi spasi.
        foreach (self::SINGLE_LINE_KEYS as $key) {
            if (is_string($values[$key] ?? null)) {
                $values[$key] = trim(preg_replace('/\s*\R\s*/u', ' ', $values[$key]));
            }
        }
        foreach (self::IMAGE_KEYS as $key) {
            if (isset($this->uploads[$key])) {
                if ($old = setting($key)) {
                    ImageVariants::deleteWithOriginal($old);
                }
                $values[$key] = $this->uploads[$key]->store('profil', 'public');
                $values[$key] = ImageVariants::processUpload($values[$key]);
            }
        }
        Setting::put($values);
        $this->uploads = [];
        $this->dispatch('toast', message: 'Profil instansi disimpan.');
    }

    /** Kirim email uji ke penerima notifikasi (isian yang sudah disimpan) untuk mengecek pengaturan SMTP server. */
    public function sendTestEmail(): void
    {
        $recipients = NewContactMessage::recipients();
        if ($recipients === []) {
            $this->dispatch('toast', message: 'Isi dan simpan email notifikasi atau email kontak terlebih dulu.', type: 'error');

            return;
        }

        $sample = new Message([
            'name' => 'Uji Coba Website',
            'email' => $recipients[0],
            'subject' => 'Email uji notifikasi',
            'body' => 'Ini email uji dari CMS. Bila email ini diterima, notifikasi pesan dari form Kontak sudah berfungsi.',
        ]);

        try {
            Notification::route('mail', $recipients)->notifyNow(new NewContactMessage($sample));
            $this->dispatch('toast', message: 'Email uji dikirim ke '.implode(', ', $recipients).'.');
        } catch (Throwable $e) {
            report($e);
            $this->dispatch('toast', message: 'Gagal mengirim email: '.Str::limit($e->getMessage(), 140), type: 'error');
        }
    }

    public function removeImage(string $key): void
    {
        abort_unless(in_array($key, self::IMAGE_KEYS), 404);
        unset($this->uploads[$key]);
        if ($old = setting($key)) {
            ImageVariants::deleteWithOriginal($old);
            Setting::put([$key => null]);
        }
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
