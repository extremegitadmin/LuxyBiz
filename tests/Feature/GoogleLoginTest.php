<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** "Continue with Google" for website customers. Google's servers are faked. */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function on(): void
    {
        config(['services.google.client_id' => 'test-id.apps.googleusercontent.com', 'services.google.client_secret' => 'test-secret', 'services.google.redirect' => null]);
    }

    /** Start the flow and return the state Google would send back. */
    private function start(string $next = 'dashboard'): string
    {
        $r = $this->get('/auth/google?next=' . $next);
        $r->assertRedirect();
        parse_str(parse_url($r->headers->get('Location'), PHP_URL_QUERY), $q);

        return $q['state'];
    }

    private function fakeGoogle(array $info): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok'], 200),
            'openidconnect.googleapis.com/*' => Http::response($info, 200),
        ]);
    }

    public function test_not_configured_goes_back_with_a_message(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get('/auth/google')->assertRedirect(route('auth') . '?google=unconfigured#login');
    }

    public function test_redirects_to_google_with_the_right_parameters(): void
    {
        $this->on();
        $loc = $this->get('/auth/google')->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $loc);
        parse_str(parse_url($loc, PHP_URL_QUERY), $q);
        $this->assertSame('test-id.apps.googleusercontent.com', $q['client_id']);
        $this->assertSame(route('auth.google.callback'), $q['redirect_uri']);
        $this->assertSame('openid email profile', $q['scope']);
    }

    public function test_new_customer_is_created_and_signed_in(): void
    {
        $this->on();
        $state = $this->start();
        $this->fakeGoogle(['email' => 'New.Person@Example.test', 'email_verified' => true, 'name' => 'New Person']);

        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(url('dashboard'));

        $u = User::where('email', 'new.person@example.test')->first();
        $this->assertNotNull($u);
        $this->assertNull($u->role_id);
        $this->assertFalse((bool) $u->is_super);
        $this->assertTrue((bool) $u->is_active);
        $this->assertAuthenticatedAs($u);
        $this->getJson('/api/site/me')->assertOk()->assertJsonPath('user.email', 'new.person@example.test');
        $this->get('/dashboard')->assertOk();
    }

    public function test_existing_customer_and_guest_booker_are_signed_in_without_a_duplicate(): void
    {
        $this->on();
        $guest = new User(['name' => 'Guest', 'email' => 'guest@example.test', 'password' => 'x-random-1234']);
        $guest->forceFill(['role_id' => null, 'is_super' => false, 'is_active' => false])->save();

        $state = $this->start('my-bookings');
        $this->fakeGoogle(['email' => 'guest@example.test', 'email_verified' => true, 'name' => 'Guest G']);
        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(url('my-bookings'));

        $this->assertSame(1, User::where('email', 'guest@example.test')->count());
        $this->assertTrue((bool) $guest->fresh()->is_active);
        $this->assertAuthenticatedAs($guest->fresh());
    }

    public function test_staff_cannot_sign_in_with_google(): void
    {
        $this->on();
        $staff = new User(['name' => 'Boss', 'email' => 'boss@luxy.test', 'password' => 'secret123']);
        $staff->forceFill(['is_super' => true, 'is_active' => true])->save();

        $state = $this->start();
        $this->fakeGoogle(['email' => 'boss@luxy.test', 'email_verified' => true, 'name' => 'Boss']);
        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(route('auth') . '?google=staff#login');
        $this->assertGuest();
    }

    public function test_unverified_email_wrong_state_cancel_and_failures_are_refused(): void
    {
        $this->on();
        $state = $this->start();
        $this->fakeGoogle(['email' => 'x@example.test', 'email_verified' => false, 'name' => 'X']);
        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(route('auth') . '?google=unverified#login');
        $this->assertSame(0, User::where('email', 'x@example.test')->count());

        $this->start();   // state is single use and must match
        $this->get('/auth/google/callback?code=abc&state=wrong')->assertRedirect(route('auth') . '?google=failed#login');

        $state = $this->start();
        $this->get('/auth/google/callback?error=access_denied&state=' . $state)->assertRedirect(route('auth') . '?google=cancelled#login');

        $this->assertGuest();
    }

    public function test_a_rejected_code_is_refused(): void
    {
        $this->on();
        $state = $this->start();
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->get('/auth/google/callback?code=bad&state=' . $state)->assertRedirect(route('auth') . '?google=failed#login');
        $this->assertGuest();
    }

    public function test_next_is_limited_to_a_page_name(): void
    {
        $this->on();
        $state = $this->start('https://evil.example/steal');
        $this->fakeGoogle(['email' => 'safe@example.test', 'email_verified' => true, 'name' => 'Safe']);
        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(url('dashboard'));
    }
}
