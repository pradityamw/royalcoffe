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
                'fullname' => 'Owner Te_Nang',
                'email' => 'owner@tenangcoffee.com',
                'role' => 'owner',
                'password' => Hash::make('TenangOwner#2026'),
            ],
            [
                'fullname' => 'Kasir Te_Nang',
                'email' => 'kasir@tenangcoffee.com',
                'role' => 'cashier',
                'password' => Hash::make('TenangKasir#2026'),
            ],
            [
                'fullname' => 'Dapur Te_Nang',
                'email' => 'dapur@tenangcoffee.com',
                'role' => 'kitchen',
                'password' => Hash::make('TenangDapur#2026'),
            ],
            [
                'fullname' => 'Pelayan Te_Nang',
                'email' => 'pelayan@tenangcoffee.com',
                'role' => 'waiter',
                'password' => Hash::make('TenangPelayan#2026'),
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
