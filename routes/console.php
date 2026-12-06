<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

// En local, lancer php artisan schedule:work dans un terminal dédié.
Schedule::command('payments:reconcile-mtn')->everyTenSeconds()->withoutOverlapping(10);
