<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Coupon;
use App\Models\PaymentTransaction;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\ReserveRequest;
use App\Models\SystemSetting;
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

class SuperAdminPanelCompleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $this->city = City::query()->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'name' => 'Super Admin',
            'email' => 'admin_complete_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'name' => 'Test Customer',
            'email' => 'cust_complete_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');
    }

    public function test_admin_can_onboard_provider_and_non_admin_is_blocked(): void
    {
        $this->actingAs($this->customer, 'web')
            ->get('/admin/payments')
            ->assertStatus(403);

        $this->actingAs($this->customer, 'web')
            ->post('/admin/providers', [])
            ->assertStatus(403);

        $this->actingAs($this->admin, 'web')
            ->post('/admin/providers', [
                'first_name' => 'Vikram',
                'last_name' => 'Seth',
                'email' => 'vikram.partner@spaceworq.test',
                'mobile' => '9811122233',
                'company_name' => 'Vikram Coworks Pvt Ltd',
                'city_id' => $this->city->id,
                'password' => 'StrongPass@123',
                'password_confirmation' => 'StrongPass@123',
                'onboarding_mode' => 'PENDING',
            ])
            ->assertRedirect();

        // Invalid GSTIN should fail validation cleanly
        $this->actingAs($this->admin, 'web')
            ->post('/admin/providers', [
                'first_name' => 'Vikram',
                'email' => 'badgstin@spaceworq.test',
                'mobile' => '9811122244',
                'company_name' => 'Bad GSTIN Spaces',
                'city_id' => $this->city->id,
                'gstin' => 'INVALID',
                'password' => 'StrongPass@123',
                'password_confirmation' => 'StrongPass@123',
                'onboarding_mode' => 'PENDING',
            ])
            ->assertSessionHasErrors(['gstin']);

        $provider = Provider::query()->where('company_name', 'Vikram Coworks Pvt Ltd')->firstOrFail();
        $this->assertSame(Provider::STATUS_PENDING, $provider->status);
        $this->assertSame(Provider::KYC_NOT_SUBMITTED, $provider->kyc_status);
        $this->assertDatabaseHas('provider_users', ['provider_id' => $provider->id, 'is_owner' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.provider_created', 'provider_id' => $provider->id]);

        // Pre-vetted provider onboarding sets ACTIVE + KYC_VERIFIED
        $this->actingAs($this->admin, 'web')
            ->post('/admin/providers', [
                'first_name' => 'Ananya',
                'last_name' => 'Mehta',
                'email' => 'ananya.vetted@spaceworq.test',
                'mobile' => '9822233344',
                'company_name' => 'Vetted Workspaces LLP',
                'city_id' => $this->city->id,
                'gstin' => '29ABCDE1234F1Z5',
                'pan' => 'ABCDE1234F',
                'password' => 'StrongPass@123',
                'password_confirmation' => 'StrongPass@123',
                'onboarding_mode' => 'VERIFIED_ACTIVE',
            ])
            ->assertRedirect();

        $vetted = Provider::query()->where('company_name', 'Vetted Workspaces LLP')->firstOrFail();
        $this->assertTrue($vetted->isVerifiedAndActive());

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.providers.show', $vetted))
            ->assertOk()
            ->assertSee('Vetted Workspaces LLP')
            ->assertSee('Payout Bank Accounts')
            ->assertSee('Provider Workspaces');
    }

    public function test_admin_bookings_customers_payments_refunds_and_audit_flow(): void
    {
        $owner = User::query()->create([
            'first_name' => 'Owner',
            'last_name' => 'One',
            'name' => 'Owner One',
            'email' => 'owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('Secret@123'),
            'email_verified_at' => now(),
        ]);
        $owner->assignRole('provider_owner');

        $provider = Provider::query()->create([
            'owner_user_id' => $owner->id,
            'company_name' => 'Refund Audit Workspaces',
            'slug' => 'refund-audit-' . uniqid(),
            'business_email' => $owner->email,
            'business_phone' => $owner->mobile,
            'city_id' => $this->city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $workspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'RFD-' . uniqid(),
            'slug' => 'rfd-' . uniqid(),
            'name' => 'Refund Audit Hub',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $this->city->id,
            'address_line' => '100 Refund Street',
            'total_floors' => 1,
            'total_seats' => 15,
            'available_seats' => 15,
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

        $bookResp = $this->actingAs($this->customer, 'web')
            ->postJson("/workspaces/published/{$workspace->id}/instant-book", [
                'booking_date' => now()->addDays(2)->toDateString(),
                'seat_count' => 1,
                'slot' => 'fullday',
            ])
            ->assertCreated();

        $booking = Booking::query()->findOrFail((int) $bookResp->json('data.id'));
        $booking->update([
            'status' => Booking::STATUS_UPCOMING,
            'payment_status' => Booking::PAYMENT_PAID,
        ]);

        PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'customer_user_id' => $this->customer->id,
            'gateway' => 'razorpay',
            'idempotency_key' => 'idem_adm_' . uniqid(),
            'gateway_order_id' => 'order_ADM123',
            'gateway_payment_id' => 'pay_ADM999',
            'amount' => $booking->total_amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_CAPTURED,
            'verified_at' => now(),
        ]);

        // Booking detail, Customer 360 profile & Payments ledger render cleanly
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->booking_reference)
            ->assertSee('pay_ADM999')
            ->assertSee('id="adminRecordRefundForm"', false);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.customers.show', $this->customer))
            ->assertOk()
            ->assertSee($this->customer->email)
            ->assertSee($booking->booking_reference);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('pay_ADM999')
            ->assertSee('Gross Captured');

        // Record full refund via web route
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => $booking->total_amount,
                'gateway_refund_id' => 'rfnd_ADM100',
                'reason' => 'Customer requested cancellation',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Booking::PAYMENT_REFUNDED, $booking->fresh()->payment_status);
        $this->assertDatabaseHas('refunds', [
            'booking_id' => $booking->id,
            'gateway_refund_id' => 'rfnd_ADM100',
            'status' => 'PROCESSED',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.refund_recorded',
            'provider_id' => $provider->id,
        ]);

        // Reserve request + Reports + CSV exports
        ReserveRequest::query()->create([
            'request_code' => 'REQ-ADM001',
            'workspace_id' => $workspace->id,
            'provider_id' => $provider->id,
            'customer_user_id' => $this->customer->id,
            'requested_seats' => 10,
            'move_in_date' => now()->addDays(5)->toDateString(),
            'request_summary' => 'Need 10 dedicated seats',
            'status' => 'Open',
        ]);

        $this->actingAs($this->admin, 'web')->get(route('admin.reports.bookings'))->assertOk()->assertSee($booking->booking_reference);
        $this->actingAs($this->admin, 'web')->get(route('admin.reports.reserve-requests'))->assertOk()->assertSee('REQ-ADM001');
        $this->actingAs($this->admin, 'web')->get(route('admin.reports.inventory'))->assertOk()->assertSee('Refund Audit Hub');

        $csvBookings = $this->actingAs($this->admin, 'web')->get(route('admin.reports.bookings.export'))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvBookings->headers->get('content-type'));

        $csvReserve = $this->actingAs($this->admin, 'web')->get(route('admin.reports.reserve-requests.export'))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvReserve->headers->get('content-type'));

        $csvInventory = $this->actingAs($this->admin, 'web')->get(route('admin.reports.inventory.export'))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvInventory->headers->get('content-type'));
    }

    public function test_admin_coupons_settings_and_master_data_crud(): void
    {
        // Reject > 100% percentage coupon
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => 'OVER100',
                'title' => 'Invalid Pct',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 150,
            ])
            ->assertSessionHasErrors('discount_value');

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => 'ADMIN25',
                'title' => 'Admin 25% Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 25,
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $coupon = Coupon::query()->where('code', 'ADMIN25')->firstOrFail();
        $this->assertTrue($coupon->is_active);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('ADMIN25');

        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'ADMIN25',
                'title' => 'Admin 25% Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 25,
                'is_active' => 0,
            ])
            ->assertSessionHas('status');
        $this->assertFalse($coupon->fresh()->is_active);

        $this->actingAs($this->admin, 'web')
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertSessionHas('status');
        $this->assertSoftDeleted('coupons', ['id' => $coupon->id]);
        $this->assertFalse(Coupon::withTrashed()->findOrFail($coupon->id)->is_active);

        // Settings validation & upsert
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.settings.upsert'), [
                'key' => 'booking_hold_minutes',
                'value' => 'not-an-int',
                'value_type' => 'integer',
            ])
            ->assertSessionHasErrors('value');

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.settings.upsert'), [
                'key' => 'booking_hold_minutes',
                'value' => '20',
                'value_type' => 'integer',
                'group' => 'booking',
                'is_public' => 1,
            ])
            ->assertSessionHas('status');
        $this->assertSame(20, SystemSetting::getValue('booking_hold_minutes'));

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('booking_hold_minutes');

        // Master Data: Locality + Amenity + Subcategory
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.localities.store'), [
                'city_id' => $this->city->id,
                'name' => 'Indiranagar 100ft',
                'pincode' => '560038',
            ])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('localities', ['name' => 'Indiranagar 100ft']);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.amenities.store'), [
                'name' => '24x7 Power Backup',
                'icon_key' => 'zap',
            ])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('amenities', ['name' => '24x7 Power Backup']);

        $cat = WorkspaceCategory::query()->firstOrFail();
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.subcategories.store'), [
                'category_id' => $cat->id,
                'code' => 'TEAM_POD_' . uniqid(),
                'name' => 'Team Pod',
            ])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('workspace_subcategories', ['name' => 'Team Pod']);
    }
}
