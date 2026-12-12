<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateUser extends Command
{
    protected $signature = 'arr:user {username} {--name=} {--password= : Asked when left out}';

    protected $description = 'Create a local user or reset its password';

    public function handle(): int
    {
        $password = $this->option('password') ?? $this->secret('Password (min. 10 characters)');
        if (strlen((string) $password) < 10) {
            $this->error('The password needs at least 10 characters.');

            return self::FAILURE;
        }
        $user = User::updateOrCreate(
            ['username' => $this->argument('username')],
            ['name' => $this->option('name') ?? $this->argument('username'), 'password' => $password],
        );
        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated')." user {$user->username}.");

        return self::SUCCESS;
    }
}
