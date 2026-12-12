<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateCustomerPasswordRequest;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil dan keamanan akun pelanggan.
     */
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('customer.profile.edit', [
            'user' => $user,
            'customer' => $user->customer,
            'isGoogleAccount' => filled($user->google_id),
        ]);
    }

    /**
     * Perbarui data diri dan alamat pelanggan secara sinkron antara users dan customers.
     */
    public function update(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $name = (string) $validated['name'];
        $phone = (string) $validated['phone'];
        $address = $validated['address'] ?? null;

        DB::transaction(function () use ($user, $name, $phone, $address): void {
            $user->update([
                'name' => $name,
            ]);

            $customer = Customer::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($customer !== null) {
                $customer->update([
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $address,
                ]);

                return;
            }

            $matchingCustomers = Customer::query()
                ->withMobileNumber($phone)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($matchingCustomers->contains(fn (Customer $match): bool => $match->user_id !== null)) {
                throw ValidationException::withMessages([
                    'phone' => 'Nomor WhatsApp / HP ini sudah terhubung dengan akun pelanggan lain.',
                ]);
            }

            if ($matchingCustomers->count() > 1) {
                throw ValidationException::withMessages([
                    'phone' => 'Nomor WhatsApp / HP ini tercatat pada beberapa profil. Hubungi petugas untuk melanjutkan.',
                ]);
            }

            $unclaimedCustomer = $matchingCustomers->first();

            if ($unclaimedCustomer !== null) {
                $updateData = [
                    'user_id' => $user->id,
                    'name' => $name,
                    'phone' => $phone,
                ];

                if (is_string($address) && $address !== '') {
                    $updateData['address'] = $address;
                }

                $unclaimedCustomer->update($updateData);

                return;
            }

            Customer::create([
                'user_id' => $user->id,
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
            ]);
        });

        return redirect()
            ->route('customer.profile.edit')
            ->with('status', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi akun pelanggan non-Google dan bersihkan sesi perangkat lain.
     */
    public function updatePassword(UpdateCustomerPasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()
            ->route('customer.profile.edit')
            ->with('status', 'Kata sandi akun Anda berhasil diperbarui.');
    }
}
