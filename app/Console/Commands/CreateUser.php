<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    protected $signature   = 'app:create-user
                                {--name=Admin : Nama pengguna}
                                {--email= : Alamat email}
                                {--password= : Password (min 8 karakter)}';
    protected $description = 'Buat akun pengguna baru untuk login ke BigSeller Processor';

    public function handle(): int
    {
        $name  = $this->option('name') ?: $this->ask('Nama', 'Admin');
        $email = $this->option('email') ?: $this->ask('Email');

        $validator = Validator::make(['email' => $email], ['email' => 'required|email|unique:users,email']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return Command::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password (min 8 karakter)');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
            return Command::FAILURE;
        }

        $user = User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
        ]);

        $this->info("✔ Akun berhasil dibuat:");
        $this->line("  Nama  : {$user->name}");
        $this->line("  Email : {$user->email}");
        $this->line("  ID    : {$user->id}");

        return Command::SUCCESS;
    }
}
