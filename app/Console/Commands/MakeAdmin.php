<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'tatap:make-admin {email : The email of the user to promote to admin}';

    protected $description = 'Promote a user to admin for Tatap cash-in approval';

    public function handle()
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("User with email '{$email}' not found.");

            return 1;
        }

        $user->is_admin = true;
        $user->save();

        $this->info("User '{$user->name}' ({$email}) is now an admin.");

        return 0;
    }
}
