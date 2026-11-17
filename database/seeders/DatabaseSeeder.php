<?php

namespace Database\Seeders;

use App\Models\HppEntry;
use App\Models\User;
use App\Support\DefaultData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buat akun admin default jika belum ada
        if (User::query()->count() === 0) {
            User::create([
                'name' => 'Admin',
                'email' => 'admin@bigseller.local',
                'password' => Hash::make('password'),
            ]);

            $this->command->info('Akun default dibuat: admin@bigseller.local / password');
            $this->command->warn('⚠ Segera ganti password setelah login pertama!');
        }

        $user = User::query()->orderBy('id')->first();

        if ($user === null) {
            return;
        }

        User::createDefaultStores($user);

        // Seed HPP default jika belum ada
        if (HppEntry::query()->withoutGlobalScope('user')->where('user_id', $user->id)->count() === 0) {
            HppEntry::query()->insert(array_map(
                fn ($row) => $row + ['user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()],
                DefaultData::hpp()
            ));
        }
    }
}
