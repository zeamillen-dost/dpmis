<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class ApiServiceUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
         $email    = config('services.council_api.email', 'darius@2022 ');
        $password = config('services.council_api.password', 'D0s7@2I');

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name'              => 'API Service Account',
                'password'          => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info("Seeded API service user: {$user->email}");
    }
}
