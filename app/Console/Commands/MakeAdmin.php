<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email}')]
#[Description('Give the admin role to an existing user')]
class MakeAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');

        $user = User::where('email', $email)->first();
        if (empty($user)) {
            $this->error("Aucun utilisateur n'a été trouvé avec l'adresse: {$email}");

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->email} était déjà admin");

            return self::SUCCESS;
        }

        $user->role = UserRole::Admin;
        $user->save();
        $this->info("{$user->email} est maintenant admin");

        return self::SUCCESS;
    }
}
