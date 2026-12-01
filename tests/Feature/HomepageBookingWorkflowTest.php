<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Provider;
use App\Models\ReserveRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomepageBookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Workspace $instantWorkspace;
    private Workspace $reserveWorkspace;
    private Workspace $draftWorkspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->customer = User::query()->create([
            'name' => 'Homepage Customer',
            'first_name' => 'Homepage',
            'last_name' => 'Customer',
            'email' => 'homepage_cust@example.test',
            'mobile' => '9800000901',
            'password' => Hash::make('Secret!123'),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $vendor = User::query()->create([
            'name' => 'Homepage Vendor',
            'first_name' => 'Homepage',
            'last_name' => 'Vendor',
            'email' => 'homepage_vend@example.test',
            'mobile' => '9800000902',
            'password' => Hash::make('Secret!123'),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $provider = Provider::query()->create([
            'owner_user_id' => $vendor->id,
            'company_name' => 'Homepage Spaces Ltd',
            'slug' => 'homepage-spaces-ltd',
            'brand_name' => 'Homepage Spaces',
            'business_email' => 'homepage_vend@example.test',
            'business_phone' => '9800000902',
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
            'kyc_verified_at' => now(),
        ]);

        $city = City::query()->firstOrFail();
        $dayPass = WorkspaceCategory::query()->where('code', 'DAY_PASS')->firstOrFail();
        $longTerm = WorkspaceCategory::query()->where('code', 'LONG_TERM_LEASING')->firstOrFail();
        $daySub = WorkspaceSubcategory::query()->where('category_id', $dayPass->id)->firstOrFail();
        $longSub = WorkspaceSubcategory::query()->where('category_id', $longTerm->id)->firstOrFail();

        $this->instantWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'code' => 'HP-INST-01',
            'name' => 'HP Instant Hub',
            'slug' => 'hp-instant-hub',
            'category_id' => $dayPass->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $city->id,
            'address_line' => '10 Main St',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'gst_enabled' => true,
            'tax_rate' => 18.00,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'approved_at' => now(),
            'created_by' => $vendor->id,
        ]);

        WorkspaceListingConfig::query()->create([
            'workspace_id' => $this->instantWorkspace->id,
            'subcategory_id' => $daySub->id,
            'price_per_day' => 500.00,
            'is_active' => true,
        ]);

        $this->reserveWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'code' => 'HP-RES-02',
            'name' => 'HP Reserve Hub',
            'slug' => 'hp-reserve-hub',
            'category_id' => $longTerm->id,
            'subcategory_id' => $longSub->id,
            'city_id' => $city->id,
            'address_line' => '20 Main St',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'is_instant_bookable' => false,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'approved_at' => now(),
            'created_by' => $vendor->id,
        ]);

        $this->draftWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'code' => 'HP-DRF-03',
            'name' => 'HP Draft Hub',
            'slug' => 'hp-draft-hub',
            'category_id' => $dayPass->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $city->id,
            'address_line' => '30 Main St',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_DRAFT,
            'approval_status' => Workspace::APPROVAL_PENDING,
            'is_published' => false,
            'created_by' => $vendor->id,
        ]);

        Coupon::query()->create([
            'code' => 'TEST100',
            'title' => 'Flat 100 Off',
            'discount_type' => 'FLAT',
            'discount_value' => 100.00,
            'min_order_amount' => 200.00,
            'is_active' => true,
        ]);
    }

    public function test_unauthenticated_booking_and_reserve_requests_are_rejected(): void
    {
        $this->postJson(route('customer.workspaces.instant-book', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 1,
            'slot' => 'fullday',
        ])->assertStatus(401);

        $this->postJson(route('customer.workspaces.reserve-request', $this->reserveWorkspace), [
            'requested_seats' => 2,
            'move_in_date' => now()->addDay()->toDateString(),
        ])->assertStatus(401);
    }

    public function test_server_quote_validates_coupons_and_computes_authoritative_totals(): void
    {
        $this->postJson(route('website.workspaces.quote', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 2,
            'slot' => 'fullday',
            'coupon_code' => 'TEST100',
        ])->assertOk()
            ->assertJsonPath('data.subtotal_amount', 1000)
            ->assertJsonPath('data.discount_amount', 100)
            ->assertJsonPath('data.tax_amount', 162)
            ->assertJsonPath('data.total_amount', 1062);

        $this->postJson(route('website.workspaces.quote', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 1,
            'slot' => 'fullday',
            'coupon_code' => 'INVALIDCODE',
        ])->assertStatus(422);

        $this->postJson(route('website.workspaces.quote', $this->draftWorkspace), [
            'seat_count' => 1,
            'slot' => 'fullday',
        ])->assertStatus(404);
    }

    public function test_customer_instant_booking_validation_idempotency_and_payment_fail_closed(): void
    {
        $this->actingAs($this->customer);

        // Invalid past date
        $this->postJson(route('customer.workspaces.instant-book', $this->instantWorkspace), [
            'booking_date' => now()->subDay()->toDateString(),
            'seat_count' => 1,
            'slot' => 'fullday',
        ])->assertStatus(422);

        // Exceeds available seats
        $this->postJson(route('customer.workspaces.instant-book', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 50,
            'slot' => 'fullday',
        ])->assertStatus(422);

        // Unpublished workspace
        $this->postJson(route('customer.workspaces.instant-book', $this->draftWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 1,
            'slot' => 'fullday',
        ])->assertStatus(422);

        // Valid instant booking (ignores tampered client total if sent, creates PENDING_PAYMENT / UNPAID)
        $idemKey = 'hp-idem-001';
        $resp = $this->postJson(route('customer.workspaces.instant-book', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 2,
            'slot' => 'fullday',
            'coupon_code' => 'TEST100',
            'idempotency_key' => $idemKey,
            'contact_name' => 'Homepage Customer',
            'contact_email' => 'homepage_cust@example.test',
            'contact_phone' => '9800000901',
        ]);

        $resp->assertStatus(201)
            ->assertJsonPath('data.status', Booking::STATUS_PENDING_PAYMENT)
            ->assertJsonPath('data.payment_status', Booking::PAYMENT_UNPAID)
            ->assertJsonPath('data.total_amount', 1062);

        $bookingId = $resp->json('data.id');

        // Duplicate submission with same idempotency key returns 200 and same booking ID
        $dupResp = $this->postJson(route('customer.workspaces.instant-book', $this->instantWorkspace), [
            'booking_date' => now()->addDay()->toDateString(),
            'seat_count' => 2,
            'slot' => 'fullday',
            'coupon_code' => 'TEST100',
            'idempotency_key' => $idemKey,
        ]);
        $dupResp->assertStatus(200)->assertJsonPath('data.id', $bookingId);
        $this->assertSame(1, Booking::query()->where('customer_user_id', $this->customer->id)->count());

        // Payment initiation fails closed (503) when Razorpay is unconfigured; booking remains UNPAID
        config(['spaceworq.payment.razorpay.key_id' => '', 'spaceworq.payment.razorpay.key_secret' => '']);
        $this->postJson(route('customer.bookings.payments.initiate', $bookingId), [
            'idempotency_key' => $idemKey . '-pay',
        ])->assertStatus(503);

        $this->assertSame(Booking::PAYMENT_UNPAID, Booking::query()->findOrFail($bookingId)->payment_status);
    }

    public function test_homepage_shows_dynamic_coupon_label_and_no_hardcoded_499_defaults(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('WKND20', $html);
        $this->assertStringNotContainsString('₹499', $html);
        $this->assertStringNotContainsString('₹589', $html);
        $this->assertStringContainsString('TEST100', $html);

        Coupon::query()->where('code', 'TEST100')->update(['is_active' => false]);
        $htmlNoCoupons = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Promo Code (Optional)', $htmlNoCoupons);
    }

    public function test_different_workspace_prices_and_slots_return_server_quotes(): void
    {
        $secondConfig = WorkspaceListingConfig::query()->where('workspace_id', $this->instantWorkspace->id)->firstOrFail();
        $secondConfig->update([
            'price_per_day' => 800.00,
            'price_per_half_day' => 450.00,
        ]);

        $this->postJson(route('website.workspaces.quote', $this->instantWorkspace), [
            'seat_count' => 3,
            'slot' => 'morning',
        ])->assertOk()
            ->assertJsonPath('data.unit_price', 450)
            ->assertJsonPath('data.subtotal_amount', 1350)
            ->assertJsonPath('data.tax_amount', 243)
            ->assertJsonPath('data.total_amount', 1593);
    }

    public function test_customer_reserve_request_from_homepage_persists(): void
    {
        $this->actingAs($this->customer);

        $rrResp = $this->postJson(route('customer.workspaces.reserve-request', $this->reserveWorkspace), [
            'requested_seats' => 5,
            'move_in_date' => now()->addDays(3)->toDateString(),
            'request_summary' => 'Homepage reservation request test',
        ])->assertStatus(201);

        $this->assertSame(1, ReserveRequest::query()->where('customer_user_id', $this->customer->id)->count());

        $this->get(route('customer.profile.show'))
            ->assertOk()
            ->assertSee('My Instant Bookings')
            ->assertSee('My Reserve Requests')
            ->assertSee($rrResp->json('data.request_code'));
    }
}
