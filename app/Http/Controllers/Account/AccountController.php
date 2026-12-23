<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orderCount' => $user->orders()->count(),
            'totalSpend' => (int) $user->orders()
                ->whereNotIn('status', ['cancelled'])
                ->sum('total'),
            'recentOrders' => $user->orders()->latest()->limit(3)->get(),
            'defaultAddress' => $user->addresses()->first(),
        ]);
    }
}
