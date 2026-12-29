<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'user:admin {email} {--revoke : Remove the administrator role}';

    protected $description = 'Give a registered user the administrator role, or remove it';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('There is no user with that email.');

            return self::FAILURE;
        }

        $user->is_admin = ! $this->option('revoke');
        $user->save();
        $this->info($user->is_admin ? "$user->name is now an administrator." : "$user->name is no longer an administrator.");

        return self::SUCCESS;
    }
}
