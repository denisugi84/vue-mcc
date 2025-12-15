<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Unit;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'JKTTLC-1', 'description' => 'Jakarta Technical Line Center 1'],
            ['name' => 'JKTTLC-2', 'description' => 'Jakarta Technical Line Center 2'],
            ['name' => 'JKTTLC-3', 'description' => 'Jakarta Technical Line Center 3'],
        ];

        foreach ($units as $unit) {
            Unit::create($unit);
        }
    }
}
