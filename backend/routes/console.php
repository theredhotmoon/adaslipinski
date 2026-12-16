<?php

use App\Jobs\TriggerSiteRebuild;
use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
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

// Creates an admin account, or resets its password. The password is read from a file
// (stdin by default) so it never appears in argv or shell history:
//   kubectl exec -i deploy/app -- php artisan admin:set-password jan@example.com < pw.txt
// Use it to reset a forgotten password, or to take back an account someone else
// self-registered first (login does not verify the address). Only ADMIN_EMAILS
// addresses can sign in, so other emails are refused. A reset also revokes the
// account's API tokens, which signs it out everywhere.
Artisan::command('admin:set-password {email} {--from=php://stdin : File to read the password from}', function () {
    $email = strtolower(trim($this->argument('email')));
    $allowed = array_map('strtolower', config('cms.admin_emails', []));
    if (! in_array($email, $allowed, true)) {
        $this->error("$email is not in ADMIN_EMAILS.");
        return 1;
    }

    $password = rtrim((string) @file_get_contents($this->option('from')), "\r\n");
    if (mb_strlen($password) < 12) {
        $this->error('The password must be at least 12 characters.');
        return 1;
    }

    $user = User::where('email', $email)->first();
    if ($user) {
        $user->update(['password' => Hash::make($password)]);
        $user->tokens()->each(fn ($token) => $token->revoke());
        $this->info("Password reset for $email (API tokens revoked).");
    } else {
        User::create([
            'name'     => explode('@', $email)[0],
            'email'    => $email,
            'password' => Hash::make($password),
        ]);
        $this->info("Admin $email created.");
    }

    return 0;
})->purpose('Create an admin account or reset its password (password read from stdin)');
