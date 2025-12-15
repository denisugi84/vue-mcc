<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Msao;
use App\Models\Station;
use App\Models\KanbanBoard;
use App\Http\Controllers\Api\KanbanController;
use Illuminate\Http\Request;

class KanbanIntegrationTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kanban:integration-test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a quick integration test for Kanban station draft flow';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting Kanban integration test...');

        $msao = Msao::first();
        $station = Station::first();

        if (!$msao) {
            $this->error('No MSAO record found. Aborting.');
            return 1;
        }

        if (!$station) {
            $this->error('No Station record found. Aborting.');
            return 1;
        }

        $this->info('Using MSAO id: ' . $msao->id);
        $this->info('Using Station id: ' . $station->id . ' (' . $station->name . ')');

        // Ensure a kanban board for this station exists (use station code)
        $board = KanbanBoard::firstOrCreate(['title' => $station->code], ['title' => $station->code]);
        $this->info('Using KanbanBoard id: ' . $board->id . ' title: ' . $board->title);

        $controller = new KanbanController();
        $request = new Request(['boardId' => $board->id, 'ids' => [$msao->id]]);

        $resp = $controller->updateItemState($request);

        $this->info('UpdateItemState response:');
        $this->line($resp->getContent());

        $indexResp = $controller->index();
        $data = json_decode($indexResp->getContent(), true);

        $this->info('Index boards summary:');
        $this->line('Boards count: ' . count($data['boards']));
        foreach ($data['boards'] as $b) {
            $title = $b['title'] ?? ($b['name'] ?? '');
            $itemsCount = isset($b['items']) ? count($b['items']) : 0;
            $this->line("Board: {$title} - items: {$itemsCount}");
        }

        $this->info('Integration test finished.');
        return 0;
    }
}
