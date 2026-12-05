<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Provider;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use App\Services\Booking\BookingService;
use App\Services\Booking\QuoteCalculationService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CouponLogicAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Workspace $dayPassWorkspace;

    private Workspace $meetingWorkspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $city = City::query()->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Coupon',
            'last_name' => 'Admin',
            'name' => 'Coupon Admin',
            'email' => 'coupon_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'Coupon',
            'last_name' => 'Customer',
            'name' => 'Coupon Customer',
            'email' => 'coupon_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $owner = User::query()->create([
            'first_name' => 'Space',
            'last_name' => 'Owner',
            'name' => 'Space Owner',
            'email' => 'coupon_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);
        $owner->assignRole('provider_owner');

        $provider = Provider::query()->create([
            'owner_user_id' => $owner->id,
            'company_name' => 'Coupon Test Spaces',
            'slug' => 'coupon-test-spaces-' . uniqid(),
            'business_email' => $owner->email,
            'business_phone' => $owner->mobile,
            'city_id' => $city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $dayCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $daySub = WorkspaceSubcategory::query()->where('category_id', $dayCat->id)->firstOrFail();

        $this->dayPassWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'CPN-DAY-' . uniqid(),
            'slug' => 'cpn-day-' . uniqid(),
            'name' => 'Day Pass Coupon Hub',
            'category_id' => $dayCat->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $city->id,
            'address_line' => '10 Promo Road',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $this->dayPassWorkspace->id,
            'subcategory_id' => $daySub->id,
            'price_per_day' => 1000,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $meetCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_MEETINGS_EVENTS)->firstOrFail();
        $meetSub = WorkspaceSubcategory::query()->where('category_id', $meetCat->id)->firstOrFail();

        $this->meetingWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'CPN-MTG-' . uniqid(),
            'slug' => 'cpn-mtg-' . uniqid(),
            'name' => 'Meeting Coupon Suite',
            'category_id' => $meetCat->id,
            'subcategory_id' => $meetSub->id,
            'city_id' => $city->id,
            'address_line' => '20 Promo Road',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $this->meetingWorkspace->id,
            'subcategory_id' => $meetSub->id,
            'price_per_day' => 2000,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);
    }

    public function test_expiry_without_starts_at_works_on_web_and_api_and_invalid_date_ranges_fail(): void
    {
        $futureDate = now()->addDays(15)->toDateString();

        // Web: expires_at without optional starts_at succeeds
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => 'nostartweb',
                'title' => 'No Start Date Web Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 15,
                'expires_at' => $futureDate,
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $webCoupon = Coupon::query()->where('code', 'NOSTARTWEB')->firstOrFail();
        $this->assertNull($webCoupon->starts_at);
        $this->assertSame("{$futureDate} 23:59:59", $webCoupon->expires_at->format('Y-m-d H:i:s'));

        // API: expires_at without optional starts_at succeeds
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'nostartapi',
                'title' => 'No Start Date API Promo',
                'discount_type' => Coupon::TYPE_FIXED,
                'discount_value' => 250,
                'expires_at' => $futureDate,
            ])
            ->assertCreated();

        $apiCoupon = Coupon::query()->where('code', 'NOSTARTAPI')->firstOrFail();
        $this->assertNull($apiCoupon->starts_at);
        $this->assertSame("{$futureDate} 23:59:59", $apiCoupon->expires_at->format('Y-m-d H:i:s'));

        // Invalid range: expires_at before starts_at must fail on both Web & API
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => 'BADRANGE1',
                'title' => 'Bad Date Window',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'starts_at' => now()->addDays(10)->toDateString(),
                'expires_at' => now()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasErrors('expires_at');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'BADRANGE2',
                'title' => 'Bad Date Window API',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'starts_at' => now()->addDays(10)->toDateString(),
                'expires_at' => now()->addDays(3)->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['expires_at']);
    }

    public function test_percentage_bounds_enforced_in_both_web_and_api_create_and_update(): void
    {
        // API create: >100% and <=0% rejected
        foreach ([0, -5, 100.01, 150] as $invalidPct) {
            $this->actingAs($this->admin, 'sanctum')
                ->postJson('/api/v1/admin/coupons', [
                    'code' => 'PCTAPI_' . str_replace(['-', '.'], '_', (string) $invalidPct),
                    'title' => 'Invalid API Pct',
                    'discount_type' => Coupon::TYPE_PERCENTAGE,
                    'discount_value' => $invalidPct,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['discount_value']);
        }

        // Web create: >100% and <=0% rejected
        foreach ([0, -1, 101] as $invalidPct) {
            $this->actingAs($this->admin, 'web')
                ->post(route('admin.coupons.store'), [
                    'code' => 'PCTWEB_' . str_replace(['-', '.'], '_', (string) $invalidPct),
                    'title' => 'Invalid Web Pct',
                    'discount_type' => Coupon::TYPE_PERCENTAGE,
                    'discount_value' => $invalidPct,
                ])
                ->assertSessionHasErrors('discount_value');
        }

        // Boundary 100% allowed & fixed > 100 allowed
        $createResp = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'FULL100',
                'title' => '100 Percent Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 100,
            ])
            ->assertCreated();

        $couponId = (int) $createResp->json('data.id');
        $coupon = Coupon::query()->findOrFail($couponId);

        // API update >100% rejected
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/coupons/{$coupon->id}", [
                'code' => 'FULL100',
                'title' => 'Too High Pct',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 125,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['discount_value']);

        // Web update >100% rejected
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'FULL100',
                'title' => 'Too High Pct Web',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 125,
            ])
            ->assertSessionHasErrors('discount_value');

        // Fixed amount > 100 allowed
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'FLAT500',
                'title' => 'Flat Rs 500 Off',
                'discount_type' => Coupon::TYPE_FIXED,
                'discount_value' => 500,
            ])
            ->assertCreated();
    }

    public function test_coupon_edit_ui_updates_fields_clears_optional_limits_and_toggle_preserves_them(): void
    {
        $coupon = Coupon::query()->create([
            'code' => 'EDITME10',
            'title' => 'Initial Title',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 10,
            'max_discount_amount' => 150,
            'min_order_amount' => 500,
            'applicable_category_code' => WorkspaceCategory::CODE_DAY_PASS,
            'usage_limit' => 50,
            'per_user_limit' => 2,
            'starts_at' => now()->subDay()->startOfDay(),
            'expires_at' => now()->addDays(10)->endOfDay(),
            'is_active' => true,
        ]);

        // Index renders Edit button, modal, and edit attributes
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('id="adminEditCouponModal"', false)
            ->assertSee('id="adminCouponEditForm"', false)
            ->assertSee('EDITME10')
            ->assertSee('js-edit-coupon-btn', false);

        // Inline toggle disable must NOT wipe optional limits or dates
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'EDITME10',
                'title' => 'Initial Title',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'is_active' => 0,
            ])
            ->assertSessionHas('status');

        $coupon->refresh();
        $this->assertFalse($coupon->is_active);
        $this->assertSame(50, $coupon->usage_limit);
        $this->assertSame('500.00', (string) $coupon->min_order_amount);
        $this->assertNotNull($coupon->expires_at);

        // Full Edit modal submission updates values and clears nullable fields when submitted empty
        $newExpiry = now()->addDays(20)->toDateString();
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'editme20',
                'title' => 'Updated 20% Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'max_discount_amount' => '',
                'min_order_amount' => '800',
                'applicable_category_code' => '',
                'usage_limit' => '100',
                'per_user_limit' => '3',
                'starts_at' => '',
                'expires_at' => $newExpiry,
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $coupon->refresh();
        $this->assertSame('EDITME20', $coupon->code);
        $this->assertSame('Updated 20% Promo', $coupon->title);
        $this->assertSame('20.00', (string) $coupon->discount_value);
        $this->assertNull($coupon->max_discount_amount);
        $this->assertSame('800.00', (string) $coupon->min_order_amount);
        $this->assertNull($coupon->applicable_category_code);
        $this->assertSame(100, $coupon->usage_limit);
        $this->assertSame(3, $coupon->per_user_limit);
        $this->assertNull($coupon->starts_at);
        $this->assertSame("{$newExpiry} 23:59:59", $coupon->expires_at->format('Y-m-d H:i:s'));
        $this->assertTrue($coupon->is_active);
    }

    public function test_coupon_date_ranges_limits_minimum_and_usage_history_preserved_on_delete(): void
    {
        /** @var QuoteCalculationService $quoteService */
        $quoteService = app(QuoteCalculationService::class);
        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);

        // 1. Future coupon rejected
        Coupon::query()->create([
            'code' => 'FUTURE20',
            'title' => 'Future Promo',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 20,
            'starts_at' => now()->addDays(2),
            'is_active' => true,
        ]);

        try {
            $quoteService->calculate($this->dayPassWorkspace, 1, 'fullday', null, null, 'FUTURE20', $this->customer);
            $this->fail('Expected ValidationException for future coupon');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // 2. Expired coupon rejected
        Coupon::query()->create([
            'code' => 'EXPIRED20',
            'title' => 'Expired Promo',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 20,
            'expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        try {
            $quoteService->calculate($this->dayPassWorkspace, 1, 'fullday', null, null, 'EXPIRED20', $this->customer);
            $this->fail('Expected ValidationException for expired coupon');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // 3. Valid coupon with category + min_order_amount + usage_limit=2 + per_user_limit=1
        $promo = Coupon::query()->create([
            'code' => 'AUDITSAVE20',
            'title' => 'Audit Safe Promo',
            'discount_type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 20,
            'max_discount_amount' => 300,
            'min_order_amount' => 1500,
            'applicable_category_code' => WorkspaceCategory::CODE_DAY_PASS,
            'usage_limit' => 2,
            'per_user_limit' => 1,
            'expires_at' => now()->addDays(5)->endOfDay(),
            'is_active' => true,
        ]);

        // Below min_order_amount (1 seat * 1000 = 1000 < 1500) -> rejected
        try {
            $quoteService->calculate($this->dayPassWorkspace, 1, 'fullday', null, null, 'AUDITSAVE20', $this->customer);
            $this->fail('Expected ValidationException below min_order_amount');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Wrong category (meeting room subtotal=2000) -> rejected
        try {
            $quoteService->calculate($this->meetingWorkspace, 1, 'fullday', null, null, 'AUDITSAVE20', $this->customer);
            $this->fail('Expected ValidationException for category mismatch');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Valid booking (2 seats * 1000 = 2000 >= 1500 -> 20% = 400 capped at max_discount_amount=300)
        $result = $bookingService->createInstantBooking(
            $this->dayPassWorkspace,
            $this->customer,
            [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 2,
                'slot' => 'fullday',
                'coupon_code' => 'AUDITSAVE20',
            ]
        );
        $booking = $result['booking'];

        $this->assertSame('300.00', (string) $booking->discount_amount);
        $this->assertSame(1, $promo->fresh()->used_count);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $promo->id,
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'discount_amount' => 300,
        ]);

        // Per-user limit=1 blocks second booking by same customer
        try {
            $quoteService->calculate($this->dayPassWorkspace, 2, 'fullday', null, null, 'AUDITSAVE20', $this->customer);
            $this->fail('Expected ValidationException when per_user_limit exceeded');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Total usage limit check for a second customer
        $otherCustomer = User::query()->create([
            'first_name' => 'Second',
            'last_name' => 'Customer',
            'name' => 'Second Customer',
            'email' => 'second_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '96' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $otherCustomer->assignRole('customer');

        $promo->update(['usage_limit' => 1]);
        try {
            $quoteService->calculate($this->dayPassWorkspace, 2, 'fullday', null, null, 'AUDITSAVE20', $otherCustomer);
            $this->fail('Expected ValidationException when total usage_limit exceeded');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Delete (Archive) coupon via Web controller: must deactivate + soft-delete while preserving coupon_usages & bookings!
        $this->actingAs($this->admin, 'web')
            ->delete(route('admin.coupons.destroy', $promo))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('coupons', ['id' => $promo->id]);
        $archived = Coupon::withTrashed()->findOrFail($promo->id);
        $this->assertFalse($archived->is_active);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $promo->id,
            'booking_id' => $booking->id,
            'discount_amount' => 300,
        ]);

        // Relationships & AuditLog still resolve cleanly after archival
        $usage = CouponUsage::query()->where('coupon_id', $promo->id)->firstOrFail();
        $this->assertSame('AUDITSAVE20', $usage->coupon?->code);
        $this->assertSame('AUDITSAVE20', $booking->fresh()->coupon?->code);

        $audit = AuditLog::query()->where('action', 'admin.coupon_deleted')->latest('id')->firstOrFail();
        $this->assertTrue((bool) ($audit->metadata['archived'] ?? false));
        $this->assertSame(1, $audit->metadata['usages_preserved'] ?? null);

        // Case-insensitive duplicate code (even for archived coupon) returns clean 422 instead of SQL 500
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'auditsave20',
                'title' => 'Duplicate Code Retry',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 15,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        // Customer cannot use archived coupon
        try {
            $quoteService->calculate($this->dayPassWorkspace, 2, 'fullday', null, null, 'AUDITSAVE20', $otherCustomer);
            $this->fail('Expected ValidationException for archived coupon');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }

        // Admin UI & API keep archived coupon and historical usage auditable
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('Archived Coupons')
            ->assertSee('Coupon Usage Audit History')
            ->assertSee('AUDITSAVE20')
            ->assertSee($booking->booking_reference);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/coupons?include_archived=1')
            ->assertOk()
            ->assertJsonFragment(['code' => 'AUDITSAVE20', 'usages_count' => 1]);
    }
}
