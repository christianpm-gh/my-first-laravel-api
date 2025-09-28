<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ResetUsers extends Command
{
    protected $signature = 'users:reset {--seed : Seed with demo users (name/email only)}';

    protected $description = 'Reset storage/app/private/users.json to an empty array or seed with demo users';

    private string $disk = 'private';
    private string $file = 'users.json';

    public function handle(): int
    {
        $seed = (bool) $this->option('seed');

        if ($seed) {
            $now = now()->toISOString();
            $data = [
                1 => ['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com', 'email_verified_at' => null, 'password' => '', 'remember_token' => null, 'created_at' => $now, 'updated_at' => $now],
                2 => ['id' => 2, 'name' => 'Bob',   'email' => 'bob@example.com',   'email_verified_at' => null, 'password' => '', 'remember_token' => null, 'created_at' => $now, 'updated_at' => $now],
            ];
        } else {
            $data = [];
        }

        Storage::disk($this->disk)->put($this->file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info('users.json has been ' . ($seed ? 'seeded with demo users' : 'reset to empty') . ' at storage/app/private/users.json');
        return self::SUCCESS;
    }
}
