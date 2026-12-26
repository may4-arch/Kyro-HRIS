<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsAppOtpService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function __construct(private WhatsAppOtpService $whatsAppOtp) {}

    /**
     * Display the OTP verification and password reset view.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'phone_number' => (string) $request->session()->get('password_reset_phone', ''),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Verify the 6-digit OTP and reset the user's password.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $rawPhone = trim($request->string('phone_number')->toString());
        $user = User::query()
            ->whereIn('phone_number', $this->whatsAppOtp->phoneVariants($rawPhone))
            ->first();

        $record = $user !== null
            ? DB::table('password_reset_otps')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->first()
            : null;

        if ($user === null || $record === null) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP tidak valid atau sudah digunakan.'],
            ]);
        }

        if (now()->isAfter($record->expires_at)) {
            DB::table('password_reset_otps')->where('id', $record->id)->delete();

            throw ValidationException::withMessages([
                'otp' => ['Kode OTP sudah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }

        if ((int) $record->attempts >= 5) {
            DB::table('password_reset_otps')->where('id', $record->id)->delete();

            throw ValidationException::withMessages([
                'otp' => ['Terlalu banyak percobaan OTP salah. Silakan minta kode baru.'],
            ]);
        }

        if (! Hash::check($request->string('otp')->toString(), $record->code_hash)) {
            $newAttempts = (int) $record->attempts + 1;

            if ($newAttempts >= 5) {
                DB::table('password_reset_otps')->where('id', $record->id)->delete();
            } else {
                DB::table('password_reset_otps')->where('id', $record->id)->update([
                    'attempts' => $newAttempts,
                ]);
            }

            throw ValidationException::withMessages([
                'otp' => ['Kode OTP tidak valid.'],
            ]);
        }

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill([
                'password' => Hash::make($request->string('password')->toString()),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('password_reset_otps')->where('user_id', $user->id)->delete();
        });

        $request->session()->forget('password_reset_phone');

        event(new PasswordReset($user));

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil direset. Silakan masuk dengan password baru Anda.');
    }
}
