<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Carbon\Carbon;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if admin already exists
        $user = User::where('email', 'admin@connectech.com')->first();

        if (!$user) {
            User::create([
                'nom' => 'Admin',
                'prenom' => 'Super',
                'email' => 'admin@connectech.com',
                'password' => Hash::make('password123'),
                'telephone' => '0000000000',
                'role' => 'admin',
                'date_creation' => Carbon::now(),
            ]);
            $this->command->info('Admin user created successfully.');
        } else {
            // FORCE PASSWORD RESET
            $user->password = Hash::make('password123');
            $user->save();
            $this->command->info('Admin user password has been reset to: password123');
        }
    }
}
