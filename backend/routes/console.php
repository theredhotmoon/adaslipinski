<?php

use App\Jobs\TriggerSiteRebuild;
use App\Models\Beneficiary;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The public site is static, so an age computed from `birth_date` is only as fresh as
// the last build. Rebuild once on the child's birthday so the age ticks over without
// anyone editing content. No-op when no deploy hook is configured.
Artisan::command('site:birthday-rebuild', function () {
    if (Beneficiary::first()?->hasBirthdayToday()) {
        TriggerSiteRebuild::schedule();
        $this->info('Birthday — site rebuild scheduled.');
    }
})->purpose('Rebuild the public site on the child\'s birthday (age update)');

Schedule::command('site:birthday-rebuild')->dailyAt('00:10');
