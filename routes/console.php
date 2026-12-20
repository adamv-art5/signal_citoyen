<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:test {email}', function (string $email) {
    $this->info('Mailer : ' . config('mail.default') . ' | Hôte : ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'));

    if (config('mail.default') === 'log') {
        $this->warn('MAIL_MAILER=log : aucun email réel ne sera envoyé (voir storage/logs/laravel.log).');
    }

    try {
        \Illuminate\Support\Facades\Mail::raw(
            'Test d\'envoi réussi depuis ' . config('app.name') . '.',
            fn ($m) => $m->to($email)->subject('Test email - ' . config('app.name'))
        );
        $this->info("Email envoyé à {$email}. Vérifiez la boîte de réception (et les spams).");
    } catch (\Throwable $e) {
        $this->error('Échec : ' . $e->getMessage());
        return 1;
    }
})->purpose('Envoie un email de test pour vérifier la configuration SMTP');
