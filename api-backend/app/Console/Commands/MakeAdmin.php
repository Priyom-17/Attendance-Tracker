<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'attendance:make-admin {email : Email address of an existing verified Google account}';

    protected $description = 'Promote an existing verified user to administrator from the server console';

    public function handle()
    {
        $email = strtolower(trim($this->argument('email')));
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error('No account was found. The user must sign in with Google before promotion.');
            return 1;
        }

        if (!$user->email_verified_at) {
            $this->error('The account email is not verified. Refusing administrator promotion.');
            return 1;
        }

        if ($user->role === 'admin') {
            $this->info('This account is already an administrator.');
            return 0;
        }

        if (!$this->confirm("Promote {$user->email} to administrator?", false)) {
            $this->warn('Administrator promotion cancelled.');
            return 1;
        }

        $user->role = 'admin';
        $user->save();

        $this->info("{$user->email} is now an administrator.");
        return 0;
    }
}
