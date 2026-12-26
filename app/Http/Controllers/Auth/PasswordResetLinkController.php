<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsAppOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function __construct(private WhatsAppOtpService $whatsAppOtp) {}

    /**
     * Display the password reset OTP request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * Generate and send a 6-digit OTP to the user's registered WhatsApp number.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
        ]);

        $rawPhone = trim($request->string('phone_number')->toString());
        $normalized = $this->whatsAppOtp->normalizePhone($rawPhone);
        $resendKey = "otp-resend:{$normalized}";
        $windowKey = "otp-window:{$normalized}|{$request->ip()}";

        if (RateLimiter::tooManyAttempts($resendKey, 1)) {
            $seconds = RateLimiter::availableIn($resendKey);

            throw ValidationException::withMessages([
                'phone_number' => ["Tunggu {$seconds} detik sebelum meminta kode OTP lagi."],
            ]);
        }

        if (RateLimiter::tooManyAttempts($windowKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($windowKey) / 60);

            throw ValidationException::withMessages([
                'phone_number' => ["Terlalu banyak permintaan OTP. Coba lagi dalam {$minutes} menit."],
            ]);
        }

        $user = User::query()
            ->whereIn('phone_number', $this->whatsAppOtp->phoneVariants($rawPhone))
            ->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone_number' => ['Nomor WhatsApp tidak terdaftar.'],
            ]);
        }

        $targetPhone = $this->whatsAppOtp->normalizePhone((string) $user->phone_number);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_otps')->where('user_id', $user->id)->delete();
        DB::table('password_reset_otps')->insert([
            'user_id' => $user->id,
            'phone_number' => $targetPhone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ]);

        if (! $this->whatsAppOtp->sendOtp($targetPhone, $code)) {
            DB::table('password_reset_otps')->where('user_id', $user->id)->delete();

            throw ValidationException::withMessages([
                'phone_number' => ['Gagal mengirim OTP ke WhatsApp. Periksa konfigurasi Fonnte Anda.'],
            ]);
        }

        RateLimiter::hit($resendKey, 60);
        RateLimiter::hit($windowKey, 900);

        $request->session()->put('password_reset_phone', $rawPhone);

        return redirect()
            ->route('password.reset')
            ->with('status', 'Kode OTP 6 digit telah dikirim ke WhatsApp Anda (berlaku 5 menit).');
    }
}
