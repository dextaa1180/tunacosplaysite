<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tuna:admin {email}', function (string $email) {
    $password = $this->secret('Password (minimal 12 karakter)');
    if (strlen((string) $password) < 12) {
        $this->error('Password terlalu pendek.');

        return 1;
    }
    $user = User::firstOrNew(['email' => $email]);
    $user->fill(['name' => 'Admin', 'password' => $password])->forceFill(['is_admin' => true])->save();
    $this->info("Admin {$email} siap. Masuk di /tuna-console.");
})->purpose('Buat atau reset akun admin');
