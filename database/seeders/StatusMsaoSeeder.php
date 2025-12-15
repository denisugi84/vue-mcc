<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\StatusMsao;

class StatusMsaoSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['description' => 'Open'],
            ['description' => 'Progress'],
            ['description' => 'Waiting DFP'],
            ['description' => 'Closed'],
            ['description' => 'Cancel'],
        ];

        foreach ($statuses as $status) {
            StatusMsao::create($status);
        }
    }
}
