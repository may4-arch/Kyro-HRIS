<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('otp-resend:6281234567890');
        RateLimiter::clear('otp-window:6281234567890|127.0.0.1');
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertOk();
    }

    public function test_otp_is_sent_via_fonnte_and_stored_hashed(): void
    {
        config()->set('services.whatsapp.driver', 'fonnte');
        config()->set('services.whatsapp.fonnte_url', 'https://api.fonnte.com/send');
        config()->set('services.whatsapp.fonnte_token', 'test-fonnte-token');

        $capturedOtp = null;

        Http::fake([
            'https://api.fonnte.com/send' => function (Request $request) use (&$capturedOtp) {
                $this->assertSame('test-fonnte-token', $request->header('Authorization')[0] ?? null);
                $this->assertSame('6281234567890', $request['target']);
                $this->assertMatchesRegularExpression('/(\d{6})/', (string) $request['message']);
                preg_match('/(\d{6})/', (string) $request['message'], $matches);
                $capturedOtp = $matches[1];

                return Http::response(['status' => true], 200);
            },
        ]);

        $user = User::factory()->create(['phone_number' => '081234567890']);

        $this->post('/forgot-password', ['phone_number' => '081234567890'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('password_reset_phone', '081234567890')
            ->assertSessionHas('status');

        $this->assertNotNull($capturedOtp);

        $record = DB::table('password_reset_otps')->where('user_id', $user->id)->first();
        $this->assertNotNull($record);
        $this->assertSame('6281234567890', $record->phone_number);
        $this->assertNotSame($capturedOtp, $record->code_hash);
        $this->assertTrue(Hash::check($capturedOtp, $record->code_hash));
    }

    public function test_forgot_password_works_with_log_driver_and_phone_format_variants(): void
    {
        config()->set('services.whatsapp.driver', 'log');
        Log::spy();

        $user = User::factory()->create(['phone_number' => '081234567890']);

        $this->post('/forgot-password', ['phone_number' => '6281234567890'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_otps', [
            'user_id' => $user->id,
            'phone_number' => '6281234567890',
        ]);
    }

    public function test_forgot_password_rejects_email_and_unknown_phone_number(): void
    {
        config()->set('services.whatsapp.driver', 'log');

        $user = User::factory()->create(['phone_number' => '081234567890']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('phone_number');

        $this->post('/forgot-password', ['phone_number' => $user->email])
            ->assertSessionHasErrors('phone_number');

        $this->post('/forgot-password', ['phone_number' => '089999999999'])
            ->assertSessionHasErrors('phone_number');

        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_forgot_password_enforces_resend_cooldown(): void
    {
        config()->set('services.whatsapp.driver', 'log');

        User::factory()->create(['phone_number' => '081234567890']);

        $this->post('/forgot-password', ['phone_number' => '081234567890'])
            ->assertRedirect(route('password.reset'));

        $this->post('/forgot-password', ['phone_number' => '081234567890'])
            ->assertSessionHasErrors('phone_number');
    }

    public function test_forgot_password_rolls_back_otp_when_fonnte_fails(): void
    {
        config()->set('services.whatsapp.driver', 'fonnte');
        config()->set('services.whatsapp.fonnte_url', 'https://api.fonnte.com/send');
        config()->set('services.whatsapp.fonnte_token', 'test-fonnte-token');

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'disconnected'], 200),
        ]);

        User::factory()->create(['phone_number' => '081234567890']);

        $this->post('/forgot-password', ['phone_number' => '081234567890'])
            ->assertSessionHasErrors('phone_number');

        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $this->get('/reset-password')->assertOk();
    }

    public function test_password_can_be_reset_with_valid_otp_and_is_single_use(): void
    {
        $user = User::factory()->create(['phone_number' => '081234567890']);

        DB::table('password_reset_otps')->insert([
            'user_id' => $user->id,
            'phone_number' => '6281234567890',
            'code_hash' => Hash::make('482910'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ]);

        $this->post('/reset-password', [
            'phone_number' => '081234567890',
            'otp' => '482910',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_otps', 0);

        $this->post('/reset-password', [
            'phone_number' => '081234567890',
            'otp' => '482910',
            'password' => 'AnotherSecret123!',
            'password_confirmation' => 'AnotherSecret123!',
        ])->assertSessionHasErrors('otp');
    }

    public function test_reset_password_rejects_expired_otp_and_invalidates_after_five_wrong_attempts(): void
    {
        $user = User::factory()->create(['phone_number' => '081234567890']);

        DB::table('password_reset_otps')->insert([
            'user_id' => $user->id,
            'phone_number' => '6281234567890',
            'code_hash' => Hash::make('111222'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'created_at' => now()->subMinutes(6),
        ]);

        $this->post('/reset-password', [
            'phone_number' => '081234567890',
            'otp' => '111222',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertSessionHasErrors('otp');

        $this->assertDatabaseCount('password_reset_otps', 0);

        DB::table('password_reset_otps')->insert([
            'user_id' => $user->id,
            'phone_number' => '6281234567890',
            'code_hash' => Hash::make('333444'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/reset-password', [
                'phone_number' => '081234567890',
                'otp' => '000000',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])->assertSessionHasErrors('otp');
        }

        $this->assertDatabaseCount('password_reset_otps', 0);
    }
}
