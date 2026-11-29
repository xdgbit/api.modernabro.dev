<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'first_name'    => 'Ali',
                'last_name'     => 'Ahmadi',
                'mobile_number' => '09120000001',
                'email'         => 'ali@example.com',
            ],
            [
                'first_name'    => 'Reza',
                'last_name'     => 'Mohammadi',
                'mobile_number' => '09120000002',
                'email'         => 'reza@example.com',
            ],
        ];

        foreach ($customers as $customer)
        {
            DB::table('user_customers')->updateOrInsert(
                ['email' => $customer['email']],
                [
                    'first_name'    => $customer['first_name'],
                    'last_name'     => $customer['last_name'],
                    'mobile_number' => $customer['mobile_number'],
                    'password'      => Hash::make('Test1405@#'),
                    'is_active'     => 1,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]
            );
        }
    }
}
