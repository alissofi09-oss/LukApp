<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Borra definitivamente las cuentas que llevan más de RESTORE_GRACE_DAYS días en la papelera
Artisan::command('lukapp:purge-deleted-accounts', function () {
    $count = User::purgeExpiredTrash();
    $this->info("Cuentas eliminadas definitivamente: {$count}");
})->purpose('Borra las cuentas que superaron el periodo de recuperación');

Schedule::command('lukapp:purge-deleted-accounts')->daily();
