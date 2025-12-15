<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CategoryMsao;

class CategoryMsaoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'HIL', 'code' => 'HIL', 'description' => 'Hold Item List', 'status' => 1],
            ['name' => 'Repetitive', 'code' => 'REP', 'description' => 'Repetitive problem', 'status' => 1],
            ['name' => 'CNR', 'code' => 'CNR', 'description' => 'Customer Notification Report', 'status' => 1],
            ['name' => 'Engineering Req', 'code' => 'ENG', 'description' => 'All Request from engineering', 'status' => 1],
            ['name' => 'PIREP', 'code' => 'PIR', 'description' => 'Pilot report', 'status' => 1],
            ['name' => 'MAREP', 'code' => 'MAR', 'description' => 'Maintenance report', 'status' => 1],
        ];

        foreach ($categories as $category) {
            CategoryMsao::create($category);
        }
    }
}
