<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['code' => 'GIA', 'name' => 'Garuda Indonesia', 'status' => 1],
            ['code' => 'CTV', 'name' => 'Citilink', 'status' => 1],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
