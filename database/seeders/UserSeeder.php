<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 30 additional test users with various data
        $users = [
            ['name' => 'Sarah Connor', 'email' => 'sarah.connor@example.com'],
            ['name' => 'Tom Brady', 'email' => 'tom.brady@example.com'],
            ['name' => 'Uma Thurman', 'email' => 'uma.thurman@example.com'],
            ['name' => 'Victor Stone', 'email' => 'victor.stone@example.com'],
            ['name' => 'Wendy Adams', 'email' => 'wendy.adams@example.com'],
            ['name' => 'Xavier Woods', 'email' => 'xavier.woods@example.com'],
            ['name' => 'Yara Greyjoy', 'email' => 'yara.greyjoy@example.com'],
            ['name' => 'Zack Morris', 'email' => 'zack.morris@example.com'],
            ['name' => 'Amy Santiago', 'email' => 'amy.santiago@example.com'],
            ['name' => 'Bruce Wayne', 'email' => 'bruce.wayne@example.com'],
            ['name' => 'Cara Dune', 'email' => 'cara.dune@example.com'],
            ['name' => 'Derek Hale', 'email' => 'derek.hale@example.com'],
            ['name' => 'Elena Gilbert', 'email' => 'elena.gilbert@example.com'],
            ['name' => 'Finn Hudson', 'email' => 'finn.hudson@example.com'],
            ['name' => 'Gina Linetti', 'email' => 'gina.linetti@example.com'],
            ['name' => 'Hank Pym', 'email' => 'hank.pym@example.com'],
            ['name' => 'Iris West', 'email' => 'iris.west@example.com'],
            ['name' => 'Jake Peralta', 'email' => 'jake.peralta@example.com'],
            ['name' => 'Kara Danvers', 'email' => 'kara.danvers@example.com'],
            ['name' => 'Luke Cage', 'email' => 'luke.cage@example.com'],
            ['name' => 'Maya Lopez', 'email' => 'maya.lopez@example.com'],
            ['name' => 'Natasha Romanoff', 'email' => 'natasha.romanoff@example.com'],
            ['name' => 'Oscar Martinez', 'email' => 'oscar.martinez@example.com'],
            ['name' => 'Pam Beesly', 'email' => 'pam.beesly@example.com'],
            ['name' => 'Quentin Lance', 'email' => 'quentin.lance@example.com'],
            ['name' => 'Rosa Diaz', 'email' => 'rosa.diaz@example.com'],
            ['name' => 'Sam Wilson', 'email' => 'sam.wilson@example.com'],
            ['name' => 'Terry Jeffords', 'email' => 'terry.jeffords@example.com'],
            ['name' => 'Ursula Buffay', 'email' => 'ursula.buffay@example.com'],
            ['name' => 'Violet Baudelaire', 'email' => 'violet.baudelaire@example.com'],
        ];

        foreach ($users as $userData) {
            \App\Models\User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'email_verified_at' => now(),
                'password' => bcrypt('password'), // Default password: "password"
                'remember_token' => \Illuminate\Support\Str::random(10),
            ]);
        }
    }
}
