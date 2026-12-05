<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\InventoryReservation;
use App\Models\PaymentTransaction;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\Refund;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use App\Services\Booking\BookingService;
use App\Services\Booking\ReserveRequestService;
use App\Services\Provider\ProviderWorkspaceService;
use App\Services\Public\WorkspaceVisibilityService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CityDeactivationBiz06Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $owner;

    private Provider $provider;

    private City $cityA;

    private City $cityB;

    private WorkspaceCategory $dayCat;

    private WorkspaceSubcategory $daySub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $this->cityA = City::query()->where('slug', 'bengaluru')->firstOrFail();
        $this->cityB = City::query()->where('slug', 'mumbai')->firstOrFail();
        $this->dayCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $this->daySub = WorkspaceSubcategory::query()->where('category_id', $this->dayCat->id)->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'City',
            'last_name' => 'Admin',
            'name' => 'City Admin',
            'email' => 'biz06_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'City',
            'last_name' => 'Customer',
            'name' => 'City Customer',
            'email' => 'biz06_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $this->owner = User::query()->create([
            'first_name' => 'City',
            'last_name' => 'Owner',
            'name' => 'City Owner',
            'email' => 'biz06_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->owner->assignRole('provider_owner');

        $this->provider = Provider::query()->create([
            'owner_user_id' => $this->owner->id,
            'company_name' => 'City Lifecycle Spaces',
            'slug' => 'city-lifecycle-' . uniqid(),
            'business_email' => $this->owner->email,
            'business_phone' => $this->owner->mobile,
            'city_id' => $this->cityA->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $role = ProviderRole::query()->create([
            'provider_id' => $this->provider->id,
            'name' => 'Provider Admin',
            'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
            'is_system' => true,
        ]);
        ProviderUser::query()->create([
            'provider_id' => $this->provider->id,
            'user_id' => $this->owner->id,
            'provider_role_id' => $role->id,
            'role_name' => 'Provider Admin',
            'is_owner' => true,
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);
    }

    private function createWorkspace(City $city, string $name, string $status = Workspace::STATUS_ACTIVE, string $approvalStatus = Workspace::APPROVAL_APPROVED, bool $isPublished = true): Workspace
    {
        $ws = Workspace::query()->create([
            'provider_id' => $this->provider->id,
            'created_by' => $this->owner->id,
            'code' => 'BIZ06-' . strtoupper(uniqid()),
            'slug' => 'biz06-' . uniqid(),
            'name' => $name,
            'category_id' => $this->dayCat->id,
            'subcategory_id' => $this->daySub->id,
            'city_id' => $city->id,
            'address_line' => '100 Lifecycle St',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'is_instant_bookable' => true,
            'status' => $status,
            'approval_status' => $approvalStatus,
            'is_published' => $isPublished,
        ]);

        WorkspaceListingConfig::query()->create([
            'workspace_id' => $ws->id,
            'subcategory_id' => $this->daySub->id,
            'price_per_day' => 500,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        return $ws;
    }

    public function test_city_deactivation_hides_workspaces_blocks_new_bookings_preserves_records_and_reactivation_respects_moderation(): void
    {
        $wsActiveEligible = $this->createWorkspace($this->cityA, 'BLR Eligible Hub');
        $wsSuspended = $this->createWorkspace($this->cityA, 'BLR Suspended Hub', Workspace::STATUS_SUSPENDED, Workspace::APPROVAL_APPROVED, false);
        $wsRejected = $this->createWorkspace($this->cityA, 'BLR Rejected Hub', Workspace::STATUS_REJECTED, Workspace::APPROVAL_REJECTED, false);
        $wsPendingReview = $this->createWorkspace($this->cityA, 'BLR InReview Hub', Workspace::STATUS_IN_REVIEW, Workspace::APPROVAL_PENDING, false);
        $wsCityB = $this->createWorkspace($this->cityB, 'BOM Control Hub');

        /** @var WorkspaceVisibilityService $visibility */
        $visibility = app(WorkspaceVisibilityService::class);
        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        /** @var ReserveRequestService $reserveService */
        $reserveService = app(ReserveRequestService::class);

        // 1. Active City workspaces remain publicly visible
        $this->assertTrue($visibility->isPubliclyVisible($wsActiveEligible));
        $this->assertTrue($visibility->publishedQuery()->whereKey($wsActiveEligible->id)->exists());
        $this->getJson('/api/v1/workspaces/published?city=bengaluru')
            ->assertOk()
            ->assertJsonFragment(['id' => $wsActiveEligible->id]);
        $this->getJson("/api/v1/workspaces/published/{$wsActiveEligible->id}")->assertOk();

        // Create an existing booking + reservation + payment + refund before City deactivation
        $booked = $bookingService->createInstantBooking($wsActiveEligible, $this->customer, [
            'booking_date' => now()->addDays(3)->toDateString(),
            'seat_count' => 2,
            'slot' => 'fullday',
        ]);
        /** @var Booking $existingBooking */
        $existingBooking = $booked['booking'];
        $existingBooking->update([
            'status' => Booking::STATUS_UPCOMING,
            'payment_status' => Booking::PAYMENT_PARTIALLY_REFUNDED,
        ]);
        $tx = PaymentTransaction::query()->create([
            'booking_id' => $existingBooking->id,
            'customer_user_id' => $this->customer->id,
            'gateway' => 'razorpay',
            'idempotency_key' => 'idem_biz06_' . uniqid(),
            'gateway_order_id' => 'order_BIZ06',
            'gateway_payment_id' => 'pay_BIZ06',
            'amount' => $existingBooking->total_amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_CAPTURED,
            'verified_at' => now(),
        ]);
        $refund = Refund::query()->create([
            'booking_id' => $existingBooking->id,
            'payment_transaction_id' => $tx->id,
            'refund_reference' => 'RF-BIZ06',
            'gateway_refund_id' => 'rfnd_BIZ06',
            'amount' => 100,
            'currency' => 'INR',
            'status' => 'PROCESSED',
            'processed_at' => now(),
        ]);

        // 2. Deactivate City A (Bengaluru) via Super Admin Web endpoint
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.cities.update', $this->cityA), [
                'is_active' => 0,
            ])
            ->assertSessionHas('status');

        $this->assertFalse((bool) $this->cityA->fresh()->is_active);

        // Inactive City workspaces are NOT publicly visible while City B remains visible
        $this->assertFalse($visibility->isPubliclyVisible($wsActiveEligible->fresh()));
        $this->assertFalse($visibility->publishedQuery()->whereKey($wsActiveEligible->id)->exists());
        $this->assertTrue($visibility->publishedQuery()->whereKey($wsCityB->id)->exists());

        $this->getJson('/api/v1/workspaces/published?city=bengaluru')
            ->assertOk()
            ->assertJsonMissing(['id' => $wsActiveEligible->id]);
        $this->getJson("/api/v1/workspaces/published/{$wsActiveEligible->id}")->assertStatus(404);
        $this->get(route('home'))->assertOk()->assertDontSee($wsActiveEligible->name);

        // 3. Inactive City workspaces CANNOT receive new bookings, quotes, or reserve requests
        $this->actingAs($this->customer, 'sanctum')
            ->postJson("/api/v1/workspaces/published/{$wsActiveEligible->id}/quote", [
                'seat_count' => 1,
                'slot' => 'fullday',
            ])
            ->assertStatus(404);

        try {
            $bookingService->createInstantBooking($wsActiveEligible->fresh(), $this->customer, [
                'booking_date' => now()->addDays(4)->toDateString(),
                'seat_count' => 1,
                'slot' => 'fullday',
            ]);
            $this->fail('Expected ValidationException when booking under an inactive city');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('workspace_id', $e->errors());
        }

        try {
            $reserveService->createOrRemind($wsActiveEligible->fresh(), $this->customer, [
                'requested_seats' => 5,
            ]);
            $this->fail('Expected ValidationException when reserving under an inactive city');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('workspace_id', $e->errors());
        }

        // 4. Prevent new workspace approval/publishing/creation under inactive City
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.workspaces.decision', $wsPendingReview), ['decision' => 'APPROVE'])
            ->assertSessionHasErrors('city');
        $this->assertSame(Workspace::STATUS_IN_REVIEW, $wsPendingReview->fresh()->status);
        $this->assertFalse((bool) $wsPendingReview->fresh()->is_published);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/workspaces/{$wsPendingReview->id}/decision", ['decision' => 'APPROVE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['city']);

        try {
            app(ProviderWorkspaceService::class)->submitForReview($wsRejected->fresh(), $this->owner);
            $this->fail('Expected ValidationException submitting workspace under inactive city');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('city_id', $e->errors());
        }

        try {
            app(ProviderWorkspaceService::class)->create($this->provider, $this->owner, [
                'name' => 'Blocked City Space',
                'category_id' => $this->dayCat->id,
                'subcategory_id' => $this->daySub->id,
                'city_id' => $this->cityA->id,
                'address_line' => '1 Inactive Rd',
                'total_floors' => 1,
                'total_seats' => 10,
                'available_seats' => 10,
            ]);
            $this->fail('Expected ValidationException creating workspace under inactive city');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('city_id', $e->errors());
        }

        // 5. Existing workspaces, bookings, reservations, payments, and refunds remain unchanged
        $this->assertDatabaseHas('workspaces', ['id' => $wsActiveEligible->id, 'status' => Workspace::STATUS_ACTIVE]);
        $this->assertSame(Booking::STATUS_UPCOMING, $existingBooking->fresh()->status);
        $this->assertSame(Booking::PAYMENT_PARTIALLY_REFUNDED, $existingBooking->fresh()->payment_status);
        $this->assertDatabaseHas('inventory_reservations', [
            'booking_id' => $existingBooking->id,
            'status' => InventoryReservation::STATUS_HELD,
        ]);
        $this->assertDatabaseHas('payment_transactions', ['id' => $tx->id, 'status' => PaymentTransaction::STATUS_CAPTURED]);
        $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'status' => 'PROCESSED']);

        // 6 & 7. Reactivating City restores ONLY eligible workspaces while keeping suspended/rejected suspended/rejected
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/cities/{$this->cityA->id}", ['is_active' => true])
            ->assertOk();

        $this->assertTrue((bool) $this->cityA->fresh()->is_active);
        $this->assertTrue($visibility->isPubliclyVisible($wsActiveEligible->fresh()));
        $this->assertTrue($visibility->publishedQuery()->whereKey($wsActiveEligible->id)->exists());

        $this->assertSame(Workspace::STATUS_SUSPENDED, $wsSuspended->fresh()->status);
        $this->assertFalse((bool) $wsSuspended->fresh()->is_published);
        $this->assertFalse($visibility->isPubliclyVisible($wsSuspended->fresh()));

        $this->assertSame(Workspace::STATUS_REJECTED, $wsRejected->fresh()->status);
        $this->assertSame(Workspace::APPROVAL_REJECTED, $wsRejected->fresh()->approval_status);
        $this->assertFalse((bool) $wsRejected->fresh()->is_published);
        $this->assertFalse($visibility->isPubliclyVisible($wsRejected->fresh()));
    }
}
