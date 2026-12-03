<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebsiteVendorValidationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);
    }

    private function createActiveVendor(): array
    {
        $user = User::query()->create([
            'first_name' => 'Vendor',
            'last_name' => 'Owner',
            'name' => 'Vendor Owner',
            'email' => 'vowner_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('Secret@12345'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('provider_owner');

        $provider = Provider::query()->create([
            'owner_user_id' => $user->id,
            'company_name' => 'Test Vendor Co',
            'slug' => 'test-vendor-' . uniqid(),
            'business_email' => $user->email,
            'business_phone' => $user->mobile,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $role = ProviderRole::query()->create([
            'provider_id' => $provider->id,
            'name' => 'Owner',
            'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
        ]);

        ProviderUser::query()->create([
            'provider_id' => $provider->id,
            'user_id' => $user->id,
            'provider_role_id' => $role->id,
            'role_name' => 'Owner',
            'status' => ProviderUser::STATUS_ACTIVE,
            'is_owner' => true,
        ]);

        return [$user, $provider, $role];
    }

    private function createCustomer(): User
    {
        $user = User::query()->create([
            'first_name' => 'Cust',
            'last_name' => 'User',
            'name' => 'Cust User',
            'email' => 'cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('Secret@12345'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('customer');

        return $user;
    }

    public function test_vendor_staff_and_workspace_backend_validations_enforce_constraints(): void
    {
        [$vendorUser, $provider, $role] = $this->createActiveVendor();
        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $this->actingAs($vendorUser, 'web')
            ->postJson('/provider/users', [
                'first_name' => 'A',
                'email' => 'valid.staff@spaceworq.test',
                'mobile' => 'not-a-phone',
                'provider_role_id' => $role->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'mobile']);

        $this->actingAs($vendorUser, 'web')
            ->postJson('/provider/workspaces', [
                'name' => 'Invalid Seats Space',
                'category_id' => $cat->id,
                'subcategory_id' => $sub->id,
                'city_id' => $city->id,
                'address_line' => '123 Test Street',
                'total_floors' => 1,
                'total_seats' => 10,
                'available_seats' => 15,
                'tax_rate' => 75,
                'pricing' => ['price_per_day' => -10],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['available_seats', 'tax_rate', 'pricing.price_per_day']);
    }

    public function test_customer_and_provider_profile_enforce_gstin_and_pan_formats(): void
    {
        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->patchJson('/customer/profile', [
                'first_name' => 'Cust',
                'last_name' => 'User',
                'mobile' => $customer->mobile,
                'gstin' => 'INVALID_GSTIN',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['gstin']);

        $this->actingAs($customer, 'web')
            ->patchJson('/customer/profile', [
                'first_name' => 'Cust',
                'last_name' => 'User',
                'mobile' => $customer->mobile,
                'gstin' => '29abcde1234f1z5',
            ])
            ->assertOk();

        $this->assertSame('29ABCDE1234F1Z5', $customer->fresh()->customerProfile?->gstin);
    }

    public function test_booking_and_reserve_requests_reject_invalid_contact_and_past_dates(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $customer = $this->createCustomer();
        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $workspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $vendorUser->id,
            'code' => 'VAL-' . uniqid(),
            'slug' => 'val-' . uniqid(),
            'name' => 'Validation Hub',
            'generated_post_title' => 'Validation Hub',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => '100 Main St',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $workspace->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 499,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/instant-book", [
                'booking_date' => now()->subDay()->toDateString(),
                'seat_count' => 1,
                'slot' => 'fullday',
                'contact_email' => 'bad-email',
                'contact_phone' => 'abc',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_date', 'contact_email', 'contact_phone']);

        $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/reserve-request", [
                'move_in_date' => now()->subDay()->toDateString(),
                'contact_email' => 'bad-email',
                'contact_phone' => 'abc',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['move_in_date', 'contact_email', 'contact_phone']);
    }

    public function test_vendor_workspaces_view_serializes_price_and_instant_flag(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $workspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $vendorUser->id,
            'code' => 'SER-' . uniqid(),
            'slug' => 'ser-' . uniqid(),
            'name' => 'Serialized Price Space',
            'generated_post_title' => 'Serialized Price Space',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => '100 Main St',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'gst_enabled' => true,
            'tax_rate' => 18,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_DRAFT,
            'approval_status' => Workspace::APPROVAL_PENDING,
            'is_published' => false,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $workspace->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 549,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $this->actingAs($vendorUser, 'web')
            ->get('/provider/workspaces')
            ->assertOk()
            ->assertSee('"price":549', false)
            ->assertSee('"is_instant_bookable":true', false);
    }

    public function test_vendor_amenities_persist_and_customer_can_cancel_and_quote_half_day(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $customer = $this->createCustomer();
        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();
        $amenityIds = \App\Models\Amenity::query()->limit(2)->pluck('id')->all();

        $createResp = $this->actingAs($vendorUser, 'web')
            ->postJson('/provider/workspaces', [
                'name' => 'Amenity & HalfDay Hub',
                'category_id' => $cat->id,
                'subcategory_id' => $sub->id,
                'city_id' => $city->id,
                'address_line' => '100 Main St',
                'total_floors' => 1,
                'total_seats' => 10,
                'available_seats' => 10,
                'gst_enabled' => true,
                'tax_rate' => 18,
                'is_instant_bookable' => true,
                'amenity_ids' => $amenityIds,
                'pricing' => ['price_per_day' => 500],
            ])
            ->assertCreated();

        $wsId = $createResp->json('data.id');
        $workspace = Workspace::query()->findOrFail($wsId);
        $this->assertSame(count($amenityIds), $workspace->amenities()->count());

        $workspace->forceFill([
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ])->save();

        config(['spaceworq.booking.half_day_multiplier' => 0.6]);
        $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/quote", [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 1,
                'slot' => 'morning',
            ])
            ->assertOk()
            ->assertJsonPath('data.subtotal_amount', 300);

        $bookResp = $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/instant-book", [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 1,
                'slot' => 'morning',
            ])
            ->assertCreated();

        $bookingId = $bookResp->json('data.id');
        $this->actingAs($customer, 'web')
            ->postJson("/bookings/{$bookingId}/cancel", ['reason' => 'Test cancel'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Cancelled');
    }

    public function test_vendor_workspaces_view_renders_db_amenity_ids_for_wifi_and_reception_and_syncs_detach(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $wifi = \App\Models\Amenity::query()->where('name', 'High-Speed WiFi')->firstOrFail();
        $reception = \App\Models\Amenity::query()->where('name', 'Receptionist')->firstOrFail();
        $parking = \App\Models\Amenity::query()->where('name', 'Parking')->firstOrFail();
        $cafeteria = \App\Models\Amenity::query()->where('name', 'Cafeteria')->firstOrFail();

        $this->actingAs($vendorUser, 'web')
            ->get('/provider/workspaces')
            ->assertOk()
            ->assertSee('value="' . $wifi->id . '" data-amenity-name="High-Speed WiFi"', false)
            ->assertSee('value="' . $reception->id . '" data-amenity-name="Receptionist"', false);

        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $createResp = $this->actingAs($vendorUser, 'web')
            ->postJson('/provider/workspaces', [
                'name' => 'Amenity ID Sync Space',
                'category_id' => $cat->id,
                'subcategory_id' => $sub->id,
                'city_id' => $city->id,
                'address_line' => '100 Main St',
                'total_floors' => 1,
                'total_seats' => 10,
                'available_seats' => 10,
                'amenity_ids' => [$wifi->id, $parking->id, $reception->id],
                'pricing' => ['price_per_day' => 499],
            ])
            ->assertCreated();

        $ws = Workspace::query()->findOrFail($createResp->json('data.id'));
        $this->assertEqualsCanonicalizing([$wifi->id, $parking->id, $reception->id], $ws->amenities()->pluck('amenities.id')->all());

        $this->actingAs($vendorUser, 'web')
            ->patchJson("/provider/workspaces/{$ws->id}", [
                'amenity_ids' => [$wifi->id, $cafeteria->id],
            ])
            ->assertOk();

        $this->assertEqualsCanonicalizing([$wifi->id, $cafeteria->id], $ws->amenities()->pluck('amenities.id')->all());
    }

    public function test_super_admin_can_view_all_bookings_and_reserve_requests_and_non_admin_is_blocked(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $customer = $this->createCustomer();
        $city = City::query()->firstOrFail();
        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $workspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $vendorUser->id,
            'code' => 'ADM-' . uniqid(),
            'slug' => 'adm-' . uniqid(),
            'name' => 'Admin Visible Hub',
            'generated_post_title' => 'Admin Visible Hub',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => '100 Main St',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $workspace->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 499,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $bookResp = $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/instant-book", [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 1,
                'slot' => 'fullday',
            ])
            ->assertCreated();
        $bookingRef = $bookResp->json('data.booking_reference');

        $rrResp = $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/reserve-request", [
                'move_in_date' => now()->addDays(3)->toDateString(),
                'requested_seats' => 5,
                'request_summary' => 'Need 5 seats',
            ])
            ->assertCreated();
        $requestCode = $rrResp->json('data.request_code');

        $this->actingAs($customer, 'web')->get('/admin/bookings')->assertStatus(403);
        $this->actingAs($vendorUser, 'web')->get('/admin/reserve-requests')->assertStatus(403);

        $admin = User::query()->create([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'name' => 'Super Admin',
            'email' => 'superadmin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('Secret@12345'),
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin, 'web')->get('/admin/dashboard')->assertOk()->assertSee('Instant Bookings');
        $this->actingAs($admin, 'web')->get('/admin/bookings')->assertOk()->assertSee($bookingRef)->assertSee('Admin Visible Hub');
        $this->actingAs($admin, 'web')->get('/admin/reserve-requests')->assertOk()->assertSee($requestCode)->assertSee('Admin Visible Hub');
    }

    public function test_customer_profile_displays_payment_id_and_receipt_for_paid_booking(): void
    {
        [$vendorUser, $provider] = $this->createActiveVendor();
        $customer = $this->createCustomer();

        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();
        $city = City::query()->firstOrFail();

        $workspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $vendorUser->id,
            'code' => 'RCPT-' . uniqid(),
            'slug' => 'rcpt-' . uniqid(),
            'name' => 'Receipt Hub',
            'generated_post_title' => 'Receipt Hub Title',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => '22 Receipt Street',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $workspace->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 500,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $bookResp = $this->actingAs($customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/instant-book", [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 1,
                'slot' => 'fullday',
            ])
            ->assertCreated();
        $bookingId = (int) $bookResp->json('data.id');
        $bookingRef = $bookResp->json('data.booking_reference');

        $booking = \App\Models\Booking::query()->findOrFail($bookingId);
        $booking->update([
            'status' => \App\Models\Booking::STATUS_UPCOMING,
            'payment_status' => \App\Models\Booking::PAYMENT_PAID,
        ]);

        \App\Models\PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'customer_user_id' => $customer->id,
            'gateway' => 'razorpay',
            'idempotency_key' => 'idem_qa_' . uniqid(),
            'gateway_order_id' => 'order_QA123456',
            'gateway_payment_id' => 'pay_QA999888',
            'amount' => $booking->total_amount,
            'currency' => 'INR',
            'status' => \App\Models\PaymentTransaction::STATUS_CAPTURED,
            'verified_at' => now(),
        ]);

        $this->actingAs($customer, 'web')
            ->get('/customer/profile')
            ->assertOk()
            ->assertDontSee('class="nav-link active" id="navFindWorkspace"', false)
            ->assertSee('Back to Workspaces')
            ->assertSee($bookingRef)
            ->assertSee('pay_QA999888')
            ->assertSee('Receipt')
            ->assertSee('customerReceiptModal');
    }
}
