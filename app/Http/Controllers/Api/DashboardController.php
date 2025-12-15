<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Models\Order;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\UserApp;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $totalOrders = Order::count();
        $totalProducts = Product::count();
        $totalInvoices = Invoice::count();
        $totalUsers = UserApp::count();

        return response()->json([
            'statistics' => [
                ['title' => 'Total Orders', 'value' => $totalOrders, 'icon' => 'shopping-cart'],
                ['title' => 'Total Products', 'value' => $totalProducts, 'icon' => 'package'],
                ['title' => 'Total Invoices', 'value' => $totalInvoices, 'icon' => 'receipt'],
                ['title' => 'Total Users', 'value' => $totalUsers, 'icon' => 'users'],
            ],
            'recentOrders' => Order::latest()->take(5)->with('customer')->get(),
            'chartData' => [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                'datasets' => [['label' => 'Sales', 'data' => [30, 40, 35, 50, 49, 60]]],
            ],
        ], 200);
    }
}
