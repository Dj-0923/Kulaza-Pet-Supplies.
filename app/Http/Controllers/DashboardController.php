<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        return view('dashboard', [
            'todaySale' => (float) Transaction::whereDate('sold_at', $today)->sum('total'),
            'todayCount' => Transaction::whereDate('sold_at', $today)->count(),
            'productCount' => Product::count(),
            'totalSale' => (float) Transaction::sum('total'),
            'todayTransactions' => Transaction::whereDate('sold_at', $today)->orderByDesc('id')->get(),
        ]);
    }
}
