<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppOtpService
{
    /**
     * Normalize an Indonesian phone number to digits starting with country code 62.
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Return common format variants so user lookup matches regardless of prefix.
     *
     * @return list<string>
     */
    public function phoneVariants(string $phone): array
    {
        $trimmed = trim($phone);
        $normalized = $this->normalizePhone($trimmed);
        $local = str_starts_with($normalized, '62') ? '0'.substr($normalized, 2) : $normalized;

        return array_values(array_unique(array_filter([
            $trimmed,
            $normalized,
            $local,
            $normalized !== '' ? "+{$normalized}" : '',
        ])));
    }

    /**
     * Send a 6-digit password reset OTP via the configured WhatsApp driver.
     */
    public function sendOtp(string $phone, string $code): bool
    {
        $target = $this->normalizePhone($phone);
        $message = "Kode OTP reset password Kyro Anda: {$code}\n\nBerlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.";
        $driver = strtolower((string) config('services.whatsapp.driver', 'log'));

        if ($driver === 'log') {
            Log::info('WhatsApp OTP (log driver)', [
                'target' => $target,
                'otp' => $code,
            ]);

            return true;
        }

        if ($driver === 'fonnte') {
            return $this->sendViaFonnte($target, $message);
        }

        Log::warning('Unsupported WhatsApp driver configured.', ['driver' => $driver]);

        return false;
    }

    private function sendViaFonnte(string $target, string $message): bool
    {
        $url = (string) config('services.whatsapp.fonnte_url', 'https://api.fonnte.com/send');
        $token = trim((string) config('services.whatsapp.fonnte_token', ''));
        $caBundle = config('services.whatsapp.ca_bundle');
        $verify = is_string($caBundle) && $caBundle !== '' ? $caBundle : true;

        if ($token === '') {
            Log::warning('FONNTE_TOKEN belum diatur.');

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Authorization' => $token])
                ->withOptions(['verify' => $verify])
                ->asForm()
                ->post($url, [
                    'target' => $target,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            if ($response->successful() && (bool) $response->json('status', false)) {
                return true;
            }

            Log::warning('Fonnte API rejected OTP request.', [
                'http_status' => $response->status(),
                'reason' => $response->json('reason'),
            ]);

            return false;
        } catch (Throwable $exception) {
            Log::error('Fonnte API request failed.', [
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
