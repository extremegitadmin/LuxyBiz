<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ExchangeRate;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\User;
use App\Notifications\WebBookingNotification;
use Database\Seeders\CatalogueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Website booking end to end: save, pay (Razorpay test keys, faked), webhook, emails, customer login, dashboard list, admin list. */
class WebBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->seed(CatalogueDemoSeeder::class);
        ExchangeRate::create(['currency' => 'USD', 'rate' => '0.012', 'rate_date' => '2026-12-22', 'fetched_at' => now()]);
        $admin = new User(['name' => 'Boss', 'email' => 'boss@luxy.test', 'password' => 'secret123']);
        $admin->forceFill(['is_super' => true, 'is_active' => true])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function quote(string $tier = 'silver-comfort'): array
    {
        return $this->postJson('/api/site/quote', [
            'packageId' => 'demo-kerala-coast', 'tier' => $tier, 'startDate' => '2027-03-10', 'currency' => 'INR',
            'travellers' => ['adults' => 1, 'children' => 0, 'childAges' => [], 'accommodationMode' => 'shared', 'travellerType' => 'single'],
        ])->assertOk()->json();
    }

    private function submit(string $email = 'meera@example.test'): array
    {
        $q = $this->quote();
        $this->assertTrue($q['available']);

        return $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Meera Nair', 'email' => $email, 'phone' => '9876543210'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair']]],
        ])->assertCreated()->json();
    }

    private function razorpay(): void
    {
        PaymentSetting::putField('razorpay', 'enabled', '1');
        PaymentSetting::putField('razorpay', 'mode', 'sandbox');
        PaymentSetting::putField('razorpay', 'public_key', 'rzp_test_AbC123xyz');
        PaymentSetting::putField('razorpay', 'secret_key', 'RZPSECRET');
        PaymentSetting::putField('razorpay', 'webhook_secret', 'hook77');
    }

    public function test_the_tier_slug_from_the_booking_url_is_understood(): void
    {
        $this->assertTrue($this->quote('silver-comfort')['available']);
        $this->assertTrue($this->quote('silver')['available']);
        $this->assertSame($this->quote('gold-premium')['pricing']['total'], $this->quote('gold')['pricing']['total']);
        $this->assertGreaterThan($this->quote('silver')['pricing']['total'], $this->quote('platinum')['pricing']['total']);
    }

    public function test_a_guest_booking_is_saved_and_both_emails_go_out(): void
    {
        Notification::fake();
        $r = $this->submit();

        $this->assertTrue($r['accepted']);
        $b = Booking::where('reference', $r['bookingId'])->firstOrFail();
        $this->assertSame('web', $b->source);
        $this->assertSame('unpaid', $b->payment_status);
        $this->assertSame('meera@example.test', $b->user->email);
        $this->assertFalse((bool) $b->user->is_active, 'a guest has no login yet');
        $this->assertEqualsWithDelta((float) $r['total'], (float) $b->total_amount, 0.01);
        $this->assertGreaterThan(0, (float) $b->total_amount);

        Notification::assertSentTo(new AnonymousNotifiable, WebBookingNotification::class, fn ($n, $ch, $notifiable) => ($notifiable->routes['mail'] ?? null) !== null
            && array_key_exists('meera@example.test', (array) $notifiable->routes['mail']));
        Notification::assertSentTo(new AnonymousNotifiable, WebBookingNotification::class, fn ($n, $ch, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'boss@luxy.test');
    }

    public function test_ticked_health_entries_are_saved_with_the_booking(): void
    {
        $diabetes = \App\Models\HealthIntakeItem::where('name', 'Diabetes')->value('id');
        $q = $this->quote();
        $r = $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Meera Nair', 'email' => 'h@example.test'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Meera Nair']]],
            'healthIssues' => [$diabetes, 99999], 'healthIntake' => 'On insulin',
        ])->assertCreated()->json();

        $booking = Booking::where('reference', $r['bookingId'])->firstOrFail();
        // the ticked master entry is saved on its own (the unknown id is ignored), with its master id and name
        $this->assertSame(['Diabetes'], $booking->healthItems()->pluck('name')->all());
        $this->assertSame($diabetes, (int) $booking->healthItems()->value('health_intake_item_id'));
        // the message is saved on the lead traveller (encrypted at rest) and is NOT in the plain booking notes
        $this->assertSame('On insulin', $booking->travelers()->where('is_lead', true)->first()->health_notes);
        $this->assertStringNotContainsString('insulin', (string) $booking->notes);
        $this->assertStringNotContainsString('Diabetes', (string) $booking->notes);
        $this->assertNotSame('On insulin', \DB::table('booking_travelers')->where('booking_id', $booking->id)->where('is_lead', true)->value('health_notes'));
    }

    public function test_pay_without_keys_still_keeps_the_booking_and_says_why(): void
    {
        $r = $this->submit();
        $p = $this->postJson('/api/site/bookings/pay', ['bookingReference' => $r['bookingId'], 'email' => 'meera@example.test'])->assertStatus(422)->json();
        $this->assertFalse($p['ok']);
        $this->assertNotEmpty($p['message']);
        $this->assertDatabaseHas('bookings', ['reference' => $r['bookingId']]);
        $this->assertSame(0, Payment::count());
    }

    public function test_pay_with_test_keys_gives_the_razorpay_page_and_the_webhook_marks_it_paid_and_emails(): void
    {
        $this->razorpay();
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'plink_Web1', 'short_url' => 'https://rzp.io/i/web1', 'status' => 'created'], 200)]);
        $r = $this->submit();
        Notification::fake();

        $p = $this->postJson('/api/site/bookings/pay', ['bookingReference' => $r['bookingId'], 'email' => 'meera@example.test'])->assertOk()->json();
        $this->assertSame('https://rzp.io/i/web1', $p['url']);
        $pay = Payment::firstOrFail();
        $this->assertSame('online', $pay->channel);
        $this->assertSame('pending', $pay->status);
        $this->assertEqualsWithDelta((float) $r['total'], (float) $pay->amount, 0.01);
        $paise = (int) round($r['total'] * 100);

        // wrong email cannot start a payment for someone else's booking
        $this->postJson('/api/site/bookings/pay', ['bookingReference' => $r['bookingId'], 'email' => 'x@example.test'])->assertNotFound();

        $event = ['event' => 'payment_link.paid', 'payload' => [
            'payment_link' => ['entity' => ['id' => 'plink_Web1', 'status' => 'paid', 'amount_paid' => $paise, 'currency' => 'INR', 'notes' => ['payment_id' => $pay->id, 'booking_id' => $pay->booking_id]]],
            'payment' => ['entity' => ['id' => 'pay_Test1', 'amount' => $paise, 'currency' => 'INR']],
        ]];
        $raw = json_encode($event);
        $this->call('POST', '/webhooks/payments/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $raw, 'hook77'), 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_1',
        ], $raw)->assertOk();

        $this->assertSame('succeeded', $pay->fresh()->status);
        $this->assertSame('paid', Booking::first()->payment_status);
        Notification::assertSentTo(new AnonymousNotifiable, WebBookingNotification::class, fn ($n, $ch, $nf) => array_key_exists('meera@example.test', (array) ($nf->routes['mail'] ?? [])));
    }

    public function test_a_guest_cannot_take_over_an_email_that_already_has_bookings(): void
    {
        $this->submit();
        $this->postJson('/api/site/auth/register', ['name' => 'Thief', 'email' => 'meera@example.test', 'password' => 'password123'])->assertStatus(409);
        $this->getJson('/api/site/me')->assertOk()->assertJson(['user' => null]);
    }

    public function test_forgot_password_email_sets_a_password_and_the_customer_sees_the_booking(): void
    {
        $r = $this->submit();
        Notification::fake();
        $this->postJson('/api/site/auth/forgot', ['email' => 'meera@example.test'])->assertOk();
        $token = null;
        Notification::assertSentTo(User::where('email', 'meera@example.test')->first(), \App\Notifications\CustomerResetPassword::class, function ($n) use (&$token) {
            $r = new \ReflectionProperty($n, 'token'); $token = $r->getValue($n); return true;
        });
        $this->postJson('/api/site/auth/reset', ['email' => 'meera@example.test', 'token' => $token, 'password' => 'NewPass#123'])->assertOk();
        $this->postJson('/api/site/auth/login', ['email' => 'meera@example.test', 'password' => 'wrong'])->assertStatus(401);
        $this->postJson('/api/site/auth/login', ['email' => 'meera@example.test', 'password' => 'NewPass#123'])->assertOk();

        // the page prints the customer and the bookings for the portal
        $html = $this->get('/my-bookings')->assertOk()->getContent();
        $this->assertStringContainsString($r['bookingId'], $html);
        $this->assertStringContainsString('"email":"meera@example.test"', $html);

        // a customer is never let into the admin
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_a_new_customer_registers_and_a_signed_in_booking_belongs_to_them(): void
    {
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => 'ravi@example.test', 'password' => 'password123'])->assertCreated();
        $q = $this->quote();
        $r = $this->postJson('/api/site/bookings', [
            'quoteId' => $q['quoteId'], 'contact' => ['name' => 'Ravi K', 'email' => 'someone-else@example.test'],
            'travellers' => ['details' => [['type' => 'adult', 'name' => 'Ravi K']]],
        ])->assertCreated()->json();
        $this->assertSame(User::where('email', 'ravi@example.test')->value('id'), Booking::where('reference', $r['bookingId'])->value('user_id'));
        $this->assertSame(0, User::where('email', 'someone-else@example.test')->count());
    }

    public function test_customers_cannot_use_the_admin_login_and_staff_cannot_use_the_site_login(): void
    {
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => 'ravi@example.test', 'password' => 'password123'])->assertCreated();
        $this->post('/api/site/auth/logout')->assertOk();
        $this->post('/admin/login', ['email' => 'ravi@example.test', 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->postJson('/api/site/auth/login', ['email' => 'boss@luxy.test', 'password' => 'secret123'])->assertStatus(401);
    }

    public function test_the_web_booking_shows_in_the_admin_list_and_detail(): void
    {
        $r = $this->submit();
        $boss = User::where('email', 'boss@luxy.test')->first();
        $this->actingAs($boss);
        $b = Booking::where('reference', $r['bookingId'])->first();
        $this->get(route('admin.bookings.index'))->assertOk()->assertSee($r['bookingId']);
        $this->get(route('admin.bookings.show', $b))->assertOk()->assertSee($r['bookingId'])->assertSee('Meera Nair');
    }

    public function test_the_customer_dashboard_route_is_the_website_page_and_the_guard_follows_the_server_session(): void
    {
        $this->assertSame('pages.dashboard', \Illuminate\Support\Facades\Route::getRoutes()->getByName('dashboard')->defaults['view'] ?? null);
        $this->get('/dashboard')->assertOk()->assertSee("location.replace(", false);   // signed out: sent to the login page
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => 'ravi@example.test', 'password' => 'password123'])->assertCreated();
        $this->get('/dashboard')->assertOk()->assertDontSee("location.replace(", false);
    }

    private function signedUpWithBooking(string $email = 'ravi@example.test'): array
    {
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => $email, 'password' => 'password123'])->assertCreated();
        $q = $this->quote();
        $r = $this->postJson('/api/site/bookings', ['quoteId' => $q['quoteId'], 'contact' => ['name' => 'Ravi K', 'email' => $email], 'travellers' => ['details' => [['type' => 'adult', 'name' => 'Ravi K']]]])->assertCreated()->json();

        return $r;
    }

    public function test_profile_phone_is_saved_and_comes_back_on_the_next_page(): void
    {
        $this->postJson('/api/site/account/profile', ['name' => 'X', 'phone' => '9999999999'])->assertStatus(401);
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => 'ravi@example.test', 'password' => 'password123'])->assertCreated();
        $this->postJson('/api/site/account/profile', ['name' => 'Ravi Kumar', 'phone' => 'abc'])->assertStatus(422);
        $this->postJson('/api/site/account/profile', ['name' => 'Ravi Kumar', 'phone' => '+91 98765 43210'])->assertOk();
        $this->assertSame('+91 98765 43210', User::where('email', 'ravi@example.test')->value('phone'));
        $this->get('/account')->assertOk()->assertSee('"phone":"+91 98765 43210"', false)->assertSee('Ravi Kumar', false);
    }

    public function test_change_password_checks_the_current_one_and_emails(): void
    {
        $this->postJson('/api/site/auth/register', ['name' => 'Ravi K', 'email' => 'ravi@example.test', 'password' => 'password123'])->assertCreated();
        Notification::fake();
        $this->postJson('/api/site/account/password', ['current' => 'nope', 'password' => 'Brand#New123'])->assertStatus(422);
        $this->postJson('/api/site/account/password', ['current' => 'password123', 'password' => 'short'])->assertStatus(422);
        $this->postJson('/api/site/account/password', ['current' => 'password123', 'password' => 'Brand#New123'])->assertOk();
        Notification::assertSentTo(User::where('email', 'ravi@example.test')->first(), \App\Notifications\PasswordChangedNotification::class);
        $this->post('/api/site/auth/logout');
        $this->postJson('/api/site/auth/login', ['email' => 'ravi@example.test', 'password' => 'password123'])->assertStatus(401);
        $this->postJson('/api/site/auth/login', ['email' => 'ravi@example.test', 'password' => 'Brand#New123'])->assertOk();
    }

    public function test_customer_documents_upload_list_download_and_stay_private(): void
    {
        \Illuminate\Support\Facades\Storage::fake('documents');
        $r = $this->signedUpWithBooking();
        $pdf = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('passport.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $this->post('/api/site/documents', ['bookingReference' => 'LB-NOPE', 'file' => $pdf()], ['Accept' => 'application/json'])->assertStatus(422);
        $up = $this->post('/api/site/documents', ['bookingReference' => $r['bookingId'], 'file' => $pdf()], ['Accept' => 'application/json'])->assertCreated()->json();
        $this->assertSame('You', $up['document']['source']);
        $id = (int) ltrim($up['document']['id'], 'd');

        $this->get('/documents')->assertOk()->assertSee('passport.pdf', false);
        $this->get("/api/site/documents/{$id}/file")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertDatabaseHas('document_access_logs', ['document_id' => $id, 'action' => 'download']);

        // another customer can neither see nor fetch nor delete it
        $this->post('/api/site/auth/logout');
        $this->postJson('/api/site/auth/register', ['name' => 'Other', 'email' => 'other@example.test', 'password' => 'password123'])->assertCreated();
        $this->get("/api/site/documents/{$id}/file")->assertNotFound();
        $this->deleteJson("/api/site/documents/{$id}")->assertNotFound();
        $this->get('/documents')->assertDontSee('passport.pdf', false);

        // the owner can delete their own upload
        $this->post('/api/site/auth/logout');
        $this->postJson('/api/site/auth/login', ['email' => 'ravi@example.test', 'password' => 'password123'])->assertOk();
        $this->deleteJson("/api/site/documents/{$id}")->assertOk();
        $this->assertDatabaseMissing('customer_documents', ['id' => $id]);
    }
}
