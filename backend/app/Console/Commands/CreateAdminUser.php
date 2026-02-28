<?php

namespace App\Console\Commands;

use App\Models\Profile;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create
                            {--name= : Full name of the admin}
                            {--email= : Email address}
                            {--password= : Password}';

    protected $description = 'Create the initial admin user';

    public function handle(): int
    {
        $name     = $this->option('name')     ?? $this->ask('Full name');
        $email    = $this->option('email')    ?? $this->ask('Email');
        $password = $this->option('password') ?? $this->secret('Password');

        if (User::where('email', $email)->exists()) {
            $this->error("A user with email [{$email}] already exists.");
            return self::FAILURE;
        }

        $user = User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
        ]);

        Profile::create([
            'user_id'   => $user->id,
            'full_name' => $name,
            'email'     => $email,
        ]);

        UserRole::create([
            'user_id' => $user->id,
            'role'    => 'admin',
        ]);

        $this->info("Admin user created successfully!");
        $this->table(['Field', 'Value'], [
            ['Name',  $name],
            ['Email', $email],
            ['Role',  'admin'],
        ]);

        return self::SUCCESS;
    }
}
