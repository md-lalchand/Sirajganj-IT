<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use Illuminate\\View\\View;
use Sirajganj\\CmsAddons\\Models\\Order;
use Sirajganj\\CmsAddons\\Models\\Product;
use Sirajganj\\CmsAddons\\Models\\ServiceInquiry;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'products' => Product::query()->latest('id')->paginate(20, ['*'], 'products_page'),
            'orders' => Order::query()->with('product')->latest('id')->paginate(20, ['*'], 'orders_page'),
            'inquiries' => ServiceInquiry::query()->with('product')->latest('id')->paginate(20, ['*'], 'inquiries_page'),
        ]);
    }
}
