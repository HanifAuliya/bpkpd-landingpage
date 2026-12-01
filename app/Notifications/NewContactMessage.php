<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;
use Illuminate\Support\Str;
use Throwable;

/**
 * Email ke petugas saat ada pesan baru dari form Kontak. Tombol "Balas" di aplikasi email langsung
 * mengarah ke pengirim (reply-to), dan tautan membuka Pesan Masuk di CMS.
 */
class NewContactMessage extends Notification
{
    use Queueable;

    public function __construct(public Message $message) {}

    /**
     * Penerima: "Email notifikasi pesan" di Profil Instansi (boleh beberapa, dipisah koma), atau email kontak.
     *
     * @return array<int, string>
     */
    public static function recipients(): array
    {
        $configured = (string) (setting('email_notifikasi') ?: setting('email'));

        return collect(preg_split('/[\s,;]+/', $configured))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kirim setelah respons ke pengunjung selesai, agar form tidak menunggu server email.
     * Kegagalan kirim hanya dicatat di log; pesan tetap tersimpan di CMS.
     */
    public static function dispatchFor(Message $message): void
    {
        $recipients = self::recipients();
        if ($recipients === []) {
            return;
        }

        dispatch(function () use ($message, $recipients): void {
            try {
                Notifier::route('mail', $recipients)->notifyNow(new self($message));
            } catch (Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->message;
        $subject = $message->subject ?: Str::limit($message->body, 60);

        return (new MailMessage)
            ->subject('Pesan baru: '.Str::squish($subject))
            ->replyTo($message->email, $message->name)
            ->greeting('Pesan baru dari website')
            ->line('**Nama:** '.self::plain($message->name))
            ->line('**Email:** '.self::plain($message->email))
            ->lineIf(filled($message->phone), '**Telepon:** '.self::plain((string) $message->phone))
            ->lineIf(filled($message->subject), '**Subjek:** '.self::plain((string) $message->subject))
            ->line('**Pesan:**')
            ->line(self::plain(Str::limit($message->body, 3000)))
            ->action('Buka Pesan Masuk', route('admin.messages'))
            ->salutation('Balas email ini untuk menjawab langsung ke pengirim.');
    }

    /** Isian pengunjung ditampilkan apa adanya: karakter Markdown di-escape agar tidak menjadi tautan/format. */
    private static function plain(string $text): string
    {
        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!<>|~])/', '\\\\$1', $text);
    }
}
