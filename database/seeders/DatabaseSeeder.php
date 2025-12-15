<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UserApp;
use App\Models\Msao;
use App\Models\Order;
use App\Models\CalendarEvent;
use App\Models\Invoice;
use App\Models\Chat;
use App\Models\Message;
use App\Models\KanbanBoard;
use App\Models\KanbanItem;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Note: Roles and Units are seeded in their migrations

        // Seed Users
        $this->call(UserSeeder::class);

        // Seed Aircrafts
        $this->call(AircraftSeeder::class);

        // Seed Customers
        $this->call(CustomerSeeder::class);

        // Seed Category MSAO
        $this->call(CategoryMsaoSeeder::class);

        // Seed Status MSAO
        $this->call(StatusMsaoSeeder::class);

        // Seed Users App (for app users different from auth users)
        $this->seedUsersApp();

        // Seed MSAOs
        $this->call(MsaoSeeder::class);

        // Seed Orders
        $this->seedOrders();

        // Seed Calendar Events
        $this->seedCalendarEvents();

        // Seed Invoices
        $this->seedInvoices();

        // Seed Chat and Messages
        $this->seedChatsAndMessages();

        // Seed Kanban Boards
        $this->seedKanbanBoards();
    }

    private function seedUsersApp(): void
    {
        // UserApp now shares the same table with User model
        // Users are already seeded by UserSeeder
        // This method is kept for backward compatibility but does nothing
        // as all users are now in the UserSeeder
    }

    private function seedOrders(): void
    {
        // Get count of existing MSAOs and Customers
        $msaoCount = \App\Models\Msao::count();
        $customerCount = \App\Models\Customer::count();
        
        for ($i = 1; $i <= 10; $i++) {
            Order::create([
                'order_number' => 'ORD-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'customer_id' => $customerCount > 0 ? rand(1, $customerCount) : 1,
                'msao_id' => $msaoCount > 0 ? rand(1, min(10, $msaoCount)) : null,
                'qty' => rand(1, 5),
                'total' => '$' . rand(100, 5000),
                'status' => ['pending', 'processing', 'shipped', 'delivered'][rand(0, 3)],
                'payment_method' => ['credit_card', 'debit_card', 'paypal'][rand(0, 2)],
                'payment_status' => ['pending', 'completed', 'failed'][rand(0, 2)],
                'order_date' => Carbon::now()->subDays(rand(0, 30)),
                'delivery_date' => Carbon::now()->addDays(rand(1, 10)),
                'customer_details' => json_encode(['address' => '123 Main St', 'city' => 'Springfield']),
            ]);
        }
    }

    private function seedCalendarEvents(): void
    {
        $events = [
            ['title' => 'Team Meeting', 'calendar' => 'business', 'description' => 'Weekly team sync', 'start_date' => Carbon::now()->addDays(1), 'end_date' => Carbon::now()->addDays(1)->addHours(2)],
            ['title' => 'Project Deadline', 'calendar' => 'business', 'description' => 'Final project deadline', 'start_date' => Carbon::now()->addDays(7), 'end_date' => Carbon::now()->addDays(7)->addHours(1)],
            ['title' => 'Conference', 'calendar' => 'business', 'description' => 'Tech conference', 'start_date' => Carbon::now()->addDays(14), 'end_date' => Carbon::now()->addDays(16)],
            ['title' => 'Holiday', 'calendar' => 'holiday', 'description' => 'National holiday', 'start_date' => Carbon::now()->addDays(10), 'end_date' => Carbon::now()->addDays(10)],
            ['title' => 'Personal', 'calendar' => 'personal', 'description' => 'Personal appointment', 'start_date' => Carbon::now()->addDays(3), 'end_date' => Carbon::now()->addDays(3)->addHours(1)],
        ];

        foreach ($events as $event) {
            CalendarEvent::create(array_merge($event, [
                'user_id' => 1,
                'extended_props' => json_encode(['location' => 'Office', 'attendees' => 5]),
            ]));
        }
    }

    private function seedInvoices(): void
    {
        $customerCount = \App\Models\Customer::count();
        
        for ($i = 1; $i <= 5; $i++) {
            Invoice::create([
                'invoice_number' => 'INV-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'client_id' => $customerCount > 0 ? rand(1, $customerCount) : 1,
                'title' => 'Invoice for Services',
                'services' => json_encode(['Web Development', 'UI/UX Design', 'Consulting']),
                'total_price' => '$' . rand(1000, 10000),
                'status' => ['draft', 'sent', 'accepted'][rand(0, 2)],
                'payment_status' => ['unpaid', 'partially_paid', 'paid'][rand(0, 2)],
                'due_date' => Carbon::now()->addDays(30),
                'issued_date' => Carbon::now(),
                'client_details' => json_encode(['name' => 'Client Name', 'email' => 'client@example.com']),
            ]);
        }
    }

    private function seedChatsAndMessages(): void
    {
        $userCount = \App\Models\UserApp::count();
        
        // Create chats between users (skip if only 1 user)
        if ($userCount > 1) {
            for ($i = 2; $i <= min(5, $userCount); $i++) {
                $chat = Chat::create([
                    'user_id' => 1,
                    'contact_id' => $i,
                    'is_pinned' => rand(0, 1) === 1,
                ]);

                // Add messages
                for ($j = 0; $j < 5; $j++) {
                    Message::create([
                        'chat_id' => $chat->id,
                        'sender_id' => rand(1, $i),
                        'message' => 'Hello! This is a sample message. ' . $j,
                        'feedback' => ['like', 'love', 'laugh', null][rand(0, 3)],
                    ]);
                }
            }
        }
    }

    private function seedKanbanBoards(): void
    {
        $boards = [
            ['title' => 'In Progress', 'user_id' => 1],
            ['title' => 'In Review', 'user_id' => 1],
            ['title' => 'Done', 'user_id' => 1],
        ];

        foreach ($boards as $board) {
            $kanbanBoard = KanbanBoard::create($board);

            // Add items to each board
            for ($i = 0; $i < 3; $i++) {
                KanbanItem::create([
                    'board_id' => $kanbanBoard->id,
                    'title' => 'Task ' . ($i + 1),
                    'description' => 'Description for task ' . ($i + 1),
                    'comments' => json_encode(['Comment 1', 'Comment 2']),
                ]);
            }
        }
    }
}

