<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $developer = User::firstOrCreate(
            ['email' => 'dev@lms.com'],
            ['name' => 'Super Developer', 'password' => Hash::make('password')]
        );
        $developer->syncRoles(['developer']);

        $admin = User::firstOrCreate(
            ['email' => 'admin@lms.com'],
            ['name' => 'Admin Utama', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['admin']);

        $guru = User::firstOrCreate(
            ['email' => 'guru@lms.com'],
            ['name' => 'Guru Budi', 'password' => Hash::make('password')]
        );
        $guru->syncRoles(['guru']);

        $student = User::firstOrCreate(
            ['email' => 'murid@lms.com'],
            ['name' => 'Murid Satu', 'password' => Hash::make('password')]
        );
        $student->syncRoles(['murid']);
    }
}
