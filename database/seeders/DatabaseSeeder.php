<?php

namespace Database\Seeders;

use App\Models\CafeTable;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Owner & Staff)
        $users = [
            [
                'fullname' => 'Owner Utama',
                'email' => 'owner@coffeeshop.com',
                'role' => 'owner',
                'password' => Hash::make('password123'),
            ],
            [
                'fullname' => 'Kasir Demo',
                'email' => 'kasir@coffeeshop.com',
                'role' => 'cashier',
                'password' => Hash::make('password123'),
            ],
            [
                'fullname' => 'Kitchen Demo',
                'email' => 'dapur@coffeeshop.com',
                'role' => 'kitchen',
                'password' => Hash::make('password123'),
            ],
            [
                'fullname' => 'Pelayan Demo',
                'email' => 'pelayan@coffeeshop.com',
                'role' => 'waiter',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }

        // 2. TE_NANG Coffee - Eatery Menu (Categories & Products)
        $this->call(TenangMenuSeeder::class);

        // 3. Tables
        for ($i = 1; $i <= 10; $i++) {
            CafeTable::firstOrCreate(
                ['table_number' => "Meja {$i}"],
                [
                    'qr_code' => "table-{$i}",
                    'status' => 'available',
                    'calling_waiter' => false,
                ]
            );
        }
    }
}
