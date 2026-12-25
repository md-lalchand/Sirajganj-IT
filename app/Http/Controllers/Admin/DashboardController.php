<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Models\Order;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Models\ServiceInquiry;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'products' => Product::query()->latest()->get(),
            'orders' => Order::query()->with('product')->latest()->get(),
            'inquiries' => ServiceInquiry::query()->with('product')->latest()->get(),
        ]);
    }
}
