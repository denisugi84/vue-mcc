<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Msao;
use Carbon\Carbon;

class MsaoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $msaos = [
            [
                'msao_number' => '812345001',
                'aircraft_id' => 1, // PK-GRA
                'category_id' => 1, // HIL
                'status_id' => 1, // Open
                'create_id' => 5, // Deni Sugianto (531871)
                'create_date' => Carbon::now()->addDays(5),
                'close_date' => null,
                'description' => 'Hold Item List for CRJ1000 - Engine inspection required',
                'remarks' => 'Priority maintenance',
                'pdf_path' => '/storage/msao/812345001.pdf',
                'dfp_path' => '/storage/msao/812345001-DFP.pdf'
            ],
            [
                'msao_number' => '812345002',
                'aircraft_id' => 19, // PK-GEL
                'category_id' => 2, // REP
                'status_id' => 2, // Progress
                'create_id' => 1, // Lukman Dwi Efendy (531754)
                'create_date' => Carbon::now()->addDays(3),
                'close_date' => null,
                'description' => 'Repetitive problem - Landing gear hydraulic leak',
                'remarks' => 'Second occurrence this month',
                'pdf_path' => '/storage/msao/812345002.pdf',
                'dfp_path' => null
            ],
            [
                'msao_number' => '812345003',
                'aircraft_id' => 91, // PK-GIA (B777)
                'category_id' => 5, // PIR (PIREP)
                'status_id' => 2, // Progress
                'create_id' => 2, // Essa Tegar Prakasa (580513)
                'create_date' => Carbon::now()->addDays(2),
                'close_date' => null,
                'description' => 'Pilot report - Unusual noise from right engine during cruise',
                'remarks' => 'Reported by Captain on flight GA123',
                'pdf_path' => null,
                'dfp_path' => '/storage/msao/812345003-DFP.pdf'
            ],
            [
                'msao_number' => '812345004',
                'aircraft_id' => 101, // PK-GHA (A330)
                'category_id' => 4, // ENG (Engineering Req)
                'status_id' => 1, // Open
                'create_id' => 3, // David Harlyanto (580553)
                'create_date' => Carbon::now()->addDays(7),
                'close_date' => null,
                'description' => 'Engineering request - APU modification per SB A330-49-1234',
                'remarks' => 'Service Bulletin compliance'
            ],
            [
                'msao_number' => '812345005',
                'aircraft_id' => 128, // PK-GLC (A320)
                'category_id' => 6, // MAR (MAREP)
                'status_id' => 3, // Closed
                'create_id' => 4, // Indra Hendiawan Rexy (580000)
                'create_date' => Carbon::now()->subDays(5),
                'close_date' => Carbon::now()->subDays(3),
                'description' => 'Maintenance report - Scheduled A-Check completed',
                'remarks' => 'All items completed satisfactorily'
            ],
            [
                'msao_number' => '812345006',
                'aircraft_id' => 188, // PK-GAC (ATR72-600)
                'category_id' => 3, // CNR
                'status_id' => 2, // Progress
                'create_id' => 5, // Deni Sugianto (531871)
                'create_date' => Carbon::now()->addDays(1),
                'close_date' => null,
                'description' => 'Customer Notification Report - Seat belt replacement required',
                'remarks' => 'Manufacturer defect notification'
            ],
            [
                'msao_number' => '812345007',
                'aircraft_id' => 50, // PK-GMA (B737-800)
                'category_id' => 1, // HIL
                'status_id' => 4, // Cancel
                'create_id' => 6, // Moch Ali Reza Ramdhani (583359)
                'create_date' => Carbon::now()->subDays(2),
                'close_date' => null,
                'description' => 'Hold Item List - Cancelled due to part availability',
                'remarks' => 'Rescheduled to next maintenance window'
            ],
            [
                'msao_number' => '812345008',
                'aircraft_id' => 228, // PK-CLC (B735)
                'category_id' => 2, // REP
                'status_id' => 1, // Open
                'create_id' => 7, // Denden Ramdani (531846)
                'create_date' => Carbon::now()->addDays(10),
                'close_date' => null,
                'description' => 'Repetitive problem - Cabin pressure warning light intermittent',
                'remarks' => 'Under investigation'
            ],
            [
                'msao_number' => '812345009',
                'aircraft_id' => 100, // PK-GIE (B777)
                'category_id' => 5, // PIR
                'status_id' => 3, // Closed
                'create_id' => 8, // Iriyanto (527651)
                'create_date' => Carbon::now()->subDays(10),
                'close_date' => Carbon::now()->subDays(8),
                'description' => 'Pilot report - ILS deviation on approach - Completed calibration',
                'remarks' => 'Navigation system calibrated and tested OK'
            ],
            [
                'msao_number' => '812345010',
                'aircraft_id' => 150, // PK-GLT (A320)
                'category_id' => 6, // MAR
                'status_id' => 2, // Progress
                'create_id' => 9, // Sahriyono (527757)
                'create_date' => Carbon::now()->addDays(4),
                'close_date' => null,
                'description' => 'Maintenance report - C-Check in progress',
                'remarks' => 'Expected completion in 3 days'
            ],
        ];

        foreach ($msaos as $msao) {
            Msao::create($msao);
        }
    }
}
