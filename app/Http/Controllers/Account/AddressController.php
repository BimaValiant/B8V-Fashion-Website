<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses.index', [
            'addresses' => $request->user()->addresses,
            'maxAddresses' => Address::MAX_PER_USER,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= Address::MAX_PER_USER) {
            return back()->withErrors([
                'label' => 'Maksimal '.Address::MAX_PER_USER.' alamat tersimpan. Hapus salah satu terlebih dahulu.',
            ]);
        }

        $data = $this->validated($request);
        $address = $user->addresses()->create($data);

        if ($request->boolean('is_default') || $user->addresses()->count() === 1) {
            $address->makeDefault();
        }

        return redirect()->route('account.addresses.index')->with('status', 'Alamat berhasil ditambahkan.');
    }

    public function edit(Request $request, Address $address): View
    {
        $this->ensureOwnedBy($request, $address);

        return view('account.addresses.edit', ['address' => $address]);
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwnedBy($request, $address);

        $address->update($this->validated($request));

        if ($request->boolean('is_default')) {
            $address->makeDefault();
        }

        return redirect()->route('account.addresses.index')->with('status', 'Alamat berhasil diperbarui.');
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwnedBy($request, $address);

        $address->makeDefault();

        return back()->with('status', 'Alamat utama diperbarui.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwnedBy($request, $address);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->first()?->makeDefault();
        }

        return back()->with('status', 'Alamat dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
        ], [
            'label' => 'label alamat',
            'recipient_name' => 'nama penerima',
            'phone' => 'nomor telepon',
            'address' => 'alamat lengkap',
            'city' => 'kota / kabupaten',
            'postal_code' => 'kode pos',
        ]);
    }

    private function ensureOwnedBy(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }
}
