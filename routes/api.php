<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EcommerceController;
use App\Http\Controllers\Api\MsaoController;
use App\Http\Controllers\Api\AircraftController;
use App\Http\Controllers\Api\CategoryMsaoController;
use App\Http\Controllers\Api\StatusMsaoController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\UsersController;
use App\Http\Controllers\Api\RolesController;
use App\Http\Controllers\Api\UnitsController;
use App\Http\Controllers\Api\CalendarController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\KanbanController;
use App\Http\Controllers\Api\EmailController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\AcademyController;
use App\Http\Controllers\Api\LogisticsController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DatatableController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\HelpCenterController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AppBarSearchController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/logout', [AuthController::class, 'logout']);

// MS
Route::get('/apps/ms/msao/export-pdf', [MsaoController::class, 'exportPdf']);
Route::apiResource('/apps/ms/msao', MsaoController::class);
Route::get('/apps/ms/aircrafts', [AircraftController::class, 'index']);
Route::get('/apps/ms/categories', [CategoryMsaoController::class, 'index']);
Route::get('/apps/ms/statuses', [StatusMsaoController::class, 'index']);
Route::get('/apps/ms/customers', [CustomerController::class, 'index']);
Route::get('/apps/ms/orders', [EcommerceController::class, 'getOrders']);
Route::get('/apps/ms/orders/{id}', [EcommerceController::class, 'showOrder']);
Route::delete('/apps/ms/orders/{id}', [EcommerceController::class, 'deleteOrder']);

// Users/Roles/Units
Route::apiResource('/apps/users', UsersController::class);
Route::get('/apps/roles', [RolesController::class, 'index']);
Route::post('/apps/roles', [RolesController::class, 'store']);
Route::put('/apps/roles/{id}', [RolesController::class, 'update']);
Route::get('/apps/units', [UnitsController::class, 'index']);

// Calendar
Route::apiResource('/apps/calendar', CalendarController::class);

// Invoice
Route::apiResource('/apps/invoice', InvoiceController::class);

// Chat
Route::apiResource('/apps/chat/chats', ChatController::class);
Route::post('/apps/chat/chats/{userId}', [ChatController::class, 'getChat']);

// Kanban
Route::get('/apps/kanban', [KanbanController::class, 'index']);
Route::put('/apps/kanban/board/rename', [KanbanController::class, 'renameBoard']);
Route::put('/apps/kanban/board/state-update', [KanbanController::class, 'updateBoardState']);
Route::delete('/apps/kanban/board/{id}', [KanbanController::class, 'deleteBoard']);
Route::post('/apps/kanban/board/add', [KanbanController::class, 'addBoard']);
Route::post('/apps/kanban/item/add', [KanbanController::class, 'addItem']);
Route::put('/apps/kanban/item/state-update', [KanbanController::class, 'updateItemState']);
Route::put('/apps/kanban/item/{id}', [KanbanController::class, 'updateItem']);
Route::delete('/apps/kanban/item/{id}', [KanbanController::class, 'deleteItem']);

// Email
Route::get('/apps/email', [EmailController::class, 'index']);

// Permission
Route::apiResource('/apps/permission', PermissionController::class);

// Academy
Route::apiResource('/apps/academy', AcademyController::class);

// Logistics
Route::apiResource('/apps/logistics', LogisticsController::class);

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'index']);

// Pages - Datatable
Route::get('/pages/datatable', [DatatableController::class, 'index']);

// Pages - FAQ
Route::get('/pages/faq', [FaqController::class, 'index']);

// Pages - Help Center
Route::get('/pages/help-center', [HelpCenterController::class, 'index']);

// Pages - Profile
Route::get('/pages/profile', [ProfileController::class, 'index']);

// App Bar Search
Route::get('/app-bar-search', [AppBarSearchController::class, 'search']);
