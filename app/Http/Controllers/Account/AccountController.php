<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orderCount' => $user->orders()->count(),
            'totalSpend' => max(0, (int) $user->orders()
                ->whereNotIn('status', ['cancelled'])
                ->sum('total') - (int) $user->orders()
                ->whereNotIn('status', ['cancelled'])
                ->sum('refunded_amount')),
            'recentOrders' => $user->orders()->latest()->limit(3)->get(),
            'defaultAddress' => $user->addresses()->first(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ], [], [
            'name' => 'nama lengkap',
            'email' => 'email',
        ]);

        $emailChanged = $data['email'] !== $user->email;

        if ($emailChanged) {
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'email_verified_at' => null,
            ])->save();

            $user->sendEmailVerificationNotification();

            return redirect()
                ->route('account.index')
                ->with('status', 'Profil diperbarui. Tautan verifikasi baru telah dikirim ke email kamu.');
        }

        $user->update([
            'name' => $data['name'],
        ]);

        return redirect()
            ->route('account.index')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return redirect()
            ->route('account.index')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
