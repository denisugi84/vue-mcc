<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stations = [
            ['code' => 'TLG', 'name' => 'CGK Line Maintenance Apron', 'status' => 1],
            ['code' => 'TLH', 'name' => 'CGK Line Maintenance Hangar', 'status' => 1],
            ['code' => 'PES-Boeing', 'name' => 'Production Engineer Support Boeing', 'status' => 1],
            ['code' => 'PES-Airbus', 'name' => 'Production Engineer Support Airbus', 'status' => 1],
            ['code' => 'TLN', 'name' => 'CGK Line Maintenance Citilink', 'status' => 1],
            ['code' => 'SUB', 'name' => 'Line Maintenance Surabaya', 'status' => 1],
            ['code' => 'KNO', 'name' => 'Line Maintenance Kualanamo', 'status' => 1],
            ['code' => 'UPG', 'name' => 'Line Maintenance Ujung Pandang', 'status' => 1],
            ['code' => 'HLP', 'name' => 'Line Maintenance Halim', 'status' => 1],
            ['code' => 'YIA', 'name' => 'Line Maintenance Yogyakarta', 'status' => 1],
            ['code' => 'DPS', 'name' => 'Line Maintenance Denpasar', 'status' => 1],
            ['code' => 'SRG', 'name' => 'Line Maintenance Yogyakarta', 'status' => 1],
            ['code' => 'BPN', 'name' => 'Line Maintenance Balikpapan', 'status' => 1],
        ];

        DB::table('stations')->insert($stations);
    }
}
