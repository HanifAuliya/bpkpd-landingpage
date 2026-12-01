<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Public\Kontak;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewContactMessage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ContactNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function sendContactForm(): void
    {
        Livewire::test(Kontak::class)
            ->set('name', 'Warga HST')
            ->set('email', 'warga@contoh.test')
            ->set('subject', 'Tanya PBB')
            ->set('body', 'Bagaimana cara membayar PBB secara online?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true);
    }

    public function test_new_message_notifies_the_configured_recipients(): void
    {
        Setting::put(['email_notifikasi' => 'kepala@contoh.test, sekretariat@contoh.test']);

        $this->sendContactForm();
        $this->app->terminate();

        Notification::assertSentOnDemand(NewContactMessage::class, function (NewContactMessage $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $notifiable->routes['mail'] === ['kepala@contoh.test', 'sekretariat@contoh.test']
                && $notification->message->is(Message::firstWhere('email', 'warga@contoh.test'));
        });
    }

    public function test_contact_email_is_used_when_no_notification_email_is_set(): void
    {
        Setting::put(['email_notifikasi' => null, 'email' => 'bpkpd@contoh.test']);

        $this->assertSame(['bpkpd@contoh.test'], NewContactMessage::recipients());
    }

    public function test_mail_replies_to_the_sender_and_escapes_markdown(): void
    {
        $message = new Message([
            'name' => 'Penipu',
            'email' => 'warga@contoh.test',
            'subject' => 'Klik',
            'body' => 'Silakan [verifikasi akun](https://jahat.test) sekarang',
        ]);

        $mail = (new NewContactMessage($message))->toMail(new AnonymousNotifiable);

        $this->assertSame([['warga@contoh.test', 'Penipu']], $mail->replyTo);
        $this->assertStringContainsString('\[verifikasi akun\]\(https://jahat\.test\)', implode("\n", $mail->introLines));
    }

    public function test_nothing_is_sent_without_any_recipient(): void
    {
        Setting::put(['email_notifikasi' => null, 'email' => null]);

        $this->sendContactForm();
        $this->app->terminate();

        Notification::assertNothingSent();
        $this->assertDatabaseHas('messages', ['email' => 'warga@contoh.test']);
    }

    public function test_admin_can_set_recipients_and_send_a_test_email(): void
    {
        $this->actingAs(User::first());

        Livewire::test(Settings::class)
            ->set('form.email_notifikasi', 'satu@contoh.test, bukan-email')
            ->call('save')
            ->assertHasErrors('form.email_notifikasi')
            ->set('form.email_notifikasi', 'satu@contoh.test, dua@contoh.test')
            ->call('save')
            ->assertHasNoErrors()
            ->call('sendTestEmail')
            ->assertDispatched('toast', message: 'Email uji dikirim ke satu@contoh.test, dua@contoh.test.');

        Notification::assertSentOnDemand(NewContactMessage::class);
    }
}
