<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CompleteGoogleProfileRequest;
use App\Models\Customer;
use App\Models\User;
use App\Support\IndonesianMobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Arahkan pengguna tamu ke layar autentikasi OAuth Google.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->hasGoogleConfig()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login dengan Google belum dikonfigurasi pada server ini.',
            ]);
        }

        $canonicalUrl = $this->canonicalRedirectUrl($request);

        if ($canonicalUrl !== null) {
            return redirect()->away($canonicalUrl);
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Tangani callback OAuth Google khusus untuk peran customer.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (! $this->hasGoogleConfig()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login dengan Google belum dikonfigurasi pada server ini.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google OAuth callback gagal.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'host' => $request->getHost(),
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi Google dibatalkan atau gagal. Silakan coba lagi.',
            ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $rawEmail = $googleUser->getEmail();
        $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';
        $name = trim((string) ($googleUser->getName() ?: 'Pelanggan CUCI.IN'));

        $rawAttributes = method_exists($googleUser, 'getRaw') && is_array($googleUser->getRaw())
            ? $googleUser->getRaw()
            : (is_array($googleUser->user ?? null) ? $googleUser->user : []);
        $emailVerified = $rawAttributes['email_verified'] ?? true;

        if ($googleId === '' || $email === '' || $emailVerified === false) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google tidak memiliki alamat email terverifikasi yang valid.',
            ]);
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->first();

        if ($user === null) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();
        }

        if ($user !== null) {
            if ($user->role !== 'customer') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun admin dan staf wajib masuk menggunakan email dan password.',
                ]);
            }

            if (! $user->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
                ]);
            }

            if (blank($user->google_id)) {
                $user->update([
                    'google_id' => $googleId,
                ]);
            }
        } else {
            $user = User::create([
                'name' => mb_substr($name, 0, 100),
                'email' => $email,
                'google_id' => $googleId,
                'password' => Str::password(32),
                'role' => 'customer',
                'is_active' => true,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->customer()->exists()) {
            return redirect()->intended(route('customer.dashboard'));
        }

        return redirect()->route('auth.google.complete-profile');
    }

    /**
     * Tampilkan formulir pelengkapan nomor WhatsApp untuk customer Google baru.
     */
    public function showCompleteProfile(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->customer()->exists()) {
            return redirect()->route('customer.dashboard');
        }

        return view('auth.complete-google-profile', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan atau tautkan profil pelanggan berdasarkan nomor WhatsApp yang diisi.
     */
    public function storeCompleteProfile(CompleteGoogleProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->customer()->exists()) {
            return redirect()->route('customer.dashboard');
        }

        $phone = $request->validated('phone');
        $address = $request->validated('address');
        $linkedExisting = false;

        DB::transaction(function () use ($user, $phone, $address, &$linkedExisting): void {
            $matchingCustomers = Customer::query()
                ->whereIn('phone', IndonesianMobileNumber::variants($phone))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($matchingCustomers->contains(fn (Customer $customer): bool => $customer->user_id !== null)) {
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
                $updateData = ['user_id' => $user->id, 'phone' => $phone];

                if (is_string($address) && $address !== '') {
                    $updateData['address'] = $address;
                }

                $unclaimedCustomer->update($updateData);
                $linkedExisting = true;

                return;
            }

            Customer::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'phone' => $phone,
                'address' => $address,
            ]);
        });

        $message = $linkedExisting
            ? 'Nomor WhatsApp berhasil diverifikasi dan riwayat cucian Anda sebelumnya telah terhubung.'
            : 'Profil pelanggan berhasil dilengkapi! Selamat datang di CUCI.IN.';

        return redirect()->route('customer.dashboard')->with('status', $message);
    }

    /**
     * Samakan host awal OAuth dengan host redirect URI agar cookie sesi dan state tetap terbaca saat callback.
     */
    protected function canonicalRedirectUrl(Request $request): ?string
    {
        $configuredRedirect = trim((string) config('services.google.redirect'));

        if ($configuredRedirect === '') {
            return null;
        }

        $parsed = parse_url($configuredRedirect);

        if (! is_array($parsed)) {
            return null;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = trim((string) ($parsed['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        if (strcasecmp($request->getHost(), $host) === 0) {
            return null;
        }

        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        return sprintf('%s://%s%s%s', $scheme, $host, $port, route('auth.google.redirect', [], false));
    }

    /**
     * Pastikan kredensial OAuth Google telah dikonfigurasi sebelum memanggil Socialite.
     */
    protected function hasGoogleConfig(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
