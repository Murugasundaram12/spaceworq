<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\InventoryReservation;
use App\Models\PaymentTransaction;
use App\Models\Provider;
use App\Models\Refund;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use App\Services\AuditLogService;
use App\Services\Payment\RefundAndRevenueService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RefundAndRevenueLogicTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $vendorOwner;

    private Provider $provider;

    private User $customer;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $city = City::query()->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Finance',
            'last_name' => 'Admin',
            'name' => 'Finance Admin',
            'email' => 'finadmin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->vendorOwner = User::query()->create([
            'first_name' => 'Host',
            'last_name' => 'Partner',
            'name' => 'Host Partner',
            'email' => 'host_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('HostPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->vendorOwner->assignRole('provider_owner');

        $this->provider = Provider::query()->create([
            'owner_user_id' => $this->vendorOwner->id,
            'company_name' => 'Revenue Check Spaces',
            'slug' => 'rev-check-' . uniqid(),
            'business_email' => $this->vendorOwner->email,
            'business_phone' => $this->vendorOwner->mobile,
            'city_id' => $city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $this->workspace = Workspace::query()->create([
            'provider_id' => $this->provider->id,
            'created_by' => $this->vendorOwner->id,
            'code' => 'REV-' . uniqid(),
            'slug' => 'rev-' . uniqid(),
            'name' => 'Revenue Hub',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => '10 Finance St',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $this->workspace->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 500,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);

        $this->customer = User::query()->create([
            'first_name' => 'Pay',
            'last_name' => 'Buyer',
            'name' => 'Pay Buyer',
            'email' => 'buyer_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('BuyerPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');
    }

    private function createPaidBookingWithConfirmedInventory(float $amount = 1000.00, string $bookingStatus = Booking::STATUS_UPCOMING): array
    {
        $booking = Booking::query()->create([
            'booking_reference' => 'SWQ-' . strtoupper(uniqid()),
            'idempotency_key' => 'idem_bk_' . uniqid(),
            'workspace_id' => $this->workspace->id,
            'provider_id' => $this->provider->id,
            'customer_user_id' => $this->customer->id,
            'booking_type' => 'INSTANT_BOOKING',
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot' => 'fullday',
            'start_time' => '09:00:00',
            'end_time' => '20:00:00',
            'seat_count' => 2,
            'unit_price' => $amount / 2,
            'subtotal_amount' => $amount,
            'discount_amount' => 0,
            'taxable_amount' => $amount,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total_amount' => $amount,
            'currency' => 'INR',
            'status' => $bookingStatus,
            'payment_status' => Booking::PAYMENT_PAID,
            'contact_name' => $this->customer->name,
            'contact_email' => $this->customer->email,
            'contact_phone' => $this->customer->mobile,
        ]);

        $reservation = InventoryReservation::query()->create([
            'workspace_id' => $this->workspace->id,
            'booking_id' => $booking->id,
            'reservation_date' => $booking->booking_date,
            'start_time' => '09:00:00',
            'end_time' => '20:00:00',
            'seats_reserved' => 2,
            'status' => InventoryReservation::STATUS_CONFIRMED,
        ]);

        $tx = PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'customer_user_id' => $this->customer->id,
            'gateway' => 'razorpay',
            'idempotency_key' => 'idem_tx_' . uniqid(),
            'gateway_order_id' => 'order_' . uniqid(),
            'gateway_payment_id' => 'pay_' . uniqid(),
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentTransaction::STATUS_CAPTURED,
            'verified_at' => now(),
        ]);

        return [$booking, $tx, $reservation];
    }

    public function test_full_refund_releases_eligible_inventory_and_blocks_duplicate_refund(): void
    {
        [$booking, $tx, $reservation] = $this->createPaidBookingWithConfirmedInventory(1000.00, Booking::STATUS_UPCOMING);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 1000.00,
                'gateway_refund_id' => 'rfnd_full_001',
                'reason' => 'Full cancellation refund',
            ])
            ->assertSessionHas('status');

        $booking->refresh();
        $tx->refresh();
        $reservation->refresh();

        $this->assertSame(Booking::PAYMENT_REFUNDED, $booking->payment_status);
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertSame(PaymentTransaction::STATUS_REFUNDED, $tx->status);
        $this->assertSame(InventoryReservation::STATUS_RELEASED, $reservation->status);

        $this->assertDatabaseHas('refunds', [
            'booking_id' => $booking->id,
            'payment_transaction_id' => $tx->id,
            'gateway_refund_id' => 'rfnd_full_001',
            'amount' => 1000.00,
            'status' => Refund::STATUS_PROCESSED,
        ]);

        // Duplicate refund attempt must fail validation cleanly and never add a second refund row
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 100.00,
                'reason' => 'Duplicate attempt',
            ])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame(1, Refund::query()->where('booking_id', $booking->id)->count());
    }

    public function test_completed_booking_full_refund_preserves_completed_status_while_refunding(): void
    {
        [$booking, $tx, $reservation] = $this->createPaidBookingWithConfirmedInventory(600.00, Booking::STATUS_COMPLETED);
        $reservation->update(['status' => InventoryReservation::STATUS_RELEASED]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 600.00,
                'gateway_refund_id' => 'rfnd_comp_001',
                'reason' => 'Service quality full refund',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
        $this->assertSame(Booking::PAYMENT_REFUNDED, $booking->fresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_REFUNDED, $tx->fresh()->status);
    }

    public function test_partial_and_multiple_partial_refunds_enforce_remaining_balance(): void
    {
        [$booking, $tx, $reservation] = $this->createPaidBookingWithConfirmedInventory(1000.00, Booking::STATUS_UPCOMING);

        // First partial refund: 300.00
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 300.00,
                'gateway_refund_id' => 'rfnd_part_1',
                'reason' => 'First partial refund',
            ])
            ->assertSessionHas('status');

        $booking->refresh();
        $tx->refresh();
        $reservation->refresh();

        $this->assertSame(Booking::PAYMENT_PARTIALLY_REFUNDED, $booking->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PARTIALLY_REFUNDED, $tx->status);
        // Partial refund must NOT auto-cancel booking or release confirmed inventory
        $this->assertSame(Booking::STATUS_UPCOMING, $booking->status);
        $this->assertSame(InventoryReservation::STATUS_CONFIRMED, $reservation->status);

        // Refund exceeding remaining balance (700.01 > 700.00) must be rejected with validation error
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 700.01,
                'reason' => 'Over-refund attempt',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, Refund::query()->where('booking_id', $booking->id)->count());

        // Second partial refund: 250.00 (cumulative 550.00 / 1000.00)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 250.00,
                'gateway_refund_id' => 'rfnd_part_2',
                'reason' => 'Second partial refund',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Booking::PAYMENT_PARTIALLY_REFUNDED, $booking->fresh()->payment_status);
        $this->assertSame(InventoryReservation::STATUS_CONFIRMED, $reservation->fresh()->status);

        // Final balance refund: 450.00 (cumulative 1000.00 / 1000.00 -> becomes full refund)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 450.00,
                'gateway_refund_id' => 'rfnd_part_3',
                'reason' => 'Remaining balance refund',
            ])
            ->assertSessionHas('status');

        $this->assertSame(Booking::PAYMENT_REFUNDED, $booking->fresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_REFUNDED, $tx->fresh()->status);
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame(InventoryReservation::STATUS_RELEASED, $reservation->fresh()->status);
        $this->assertSame(3, Refund::query()->where('booking_id', $booking->id)->count());

        // No further refund possible after full settlement
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking), [
                'amount' => 1.00,
                'reason' => 'Extra refund attempt',
            ])
            ->assertSessionHasErrors('payment_status');
    }

    public function test_revenue_kpis_do_not_double_subtract_refunds_across_lifecycle(): void
    {
        [$booking1] = $this->createPaidBookingWithConfirmedInventory(1000.00);
        [$booking2] = $this->createPaidBookingWithConfirmedInventory(1000.00);

        $finance = app(RefundAndRevenueService::class);

        // 1. Before any refund: Gross = 2000, Refunds = 0, Net = 2000
        $beforeBooking = $finance->bookingRevenueMetrics();
        $beforeLedger = $finance->paymentLedgerSummary();

        $this->assertSame(2000.0, $beforeBooking['gross_paid_revenue']);
        $this->assertSame(0.0, $beforeBooking['refunds_total']);
        $this->assertSame(2000.0, $beforeBooking['net_revenue']);
        $this->assertSame(2000.0, $beforeLedger['gross_captured']);
        $this->assertSame(0.0, $beforeLedger['refunded_amount']);
        $this->assertSame(2000.0, $beforeLedger['net_collected']);

        // 2. Partial refund of 300 on booking1: Gross = 2000, Refunds = 300, Net = 1700
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking1), [
                'amount' => 300.00,
                'reason' => 'Partial credit',
            ])
            ->assertSessionHas('status');

        $partialBooking = $finance->bookingRevenueMetrics();
        $partialLedger = $finance->paymentLedgerSummary();

        $this->assertSame(2000.0, $partialBooking['gross_paid_revenue']);
        $this->assertSame(300.0, $partialBooking['refunds_total']);
        $this->assertSame(1700.0, $partialBooking['net_revenue']);
        $this->assertSame(2000.0, $partialLedger['gross_captured']);
        $this->assertSame(300.0, $partialLedger['refunded_amount']);
        $this->assertSame(1700.0, $partialLedger['net_collected']);

        // 3. Remaining 700 refund on booking1 (full refund of booking1): Gross = 2000, Refunds = 1000, Net = 1000
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.bookings.refund', $booking1), [
                'amount' => 700.00,
                'reason' => 'Remaining refund',
            ])
            ->assertSessionHas('status');

        $fullBooking = $finance->bookingRevenueMetrics();
        $fullLedger = $finance->paymentLedgerSummary();

        $this->assertSame(2000.0, $fullBooking['gross_paid_revenue']);
        $this->assertSame(1000.0, $fullBooking['refunds_total']);
        $this->assertSame(1000.0, $fullBooking['net_revenue']);
        $this->assertSame(2000.0, $fullLedger['gross_captured']);
        $this->assertSame(1000.0, $fullLedger['refunded_amount']);
        $this->assertSame(1000.0, $fullLedger['net_collected']);

        // Verify web dashboard & payments views render exact authoritative metrics
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('2,000.00')
            ->assertSee('1,000.00');
    }

    public function test_failed_refund_transaction_rolls_back_all_state_changes(): void
    {
        [$booking, $tx, $reservation] = $this->createPaidBookingWithConfirmedInventory(800.00, Booking::STATUS_UPCOMING);

        // Simulate failure inside transaction right after DB mutations
        $this->mock(AuditLogService::class, function ($mock): void {
            $mock->shouldReceive('log')
                ->once()
                ->andThrow(new \RuntimeException('Simulated DB/audit failure mid-transaction'));
        });

        try {
            app(RefundAndRevenueService::class)->recordRefund($booking, $this->admin, [
                'amount' => 800.00,
                'gateway_refund_id' => 'rfnd_fail_001',
                'reason' => 'Rollback verification',
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated DB/audit failure mid-transaction', $e->getMessage());
        }

        // Everything must be completely rolled back
        $this->assertSame(0, Refund::query()->where('booking_id', $booking->id)->count());
        $this->assertSame(Booking::PAYMENT_PAID, $booking->fresh()->payment_status);
        $this->assertSame(Booking::STATUS_UPCOMING, $booking->fresh()->status);
        $this->assertSame(PaymentTransaction::STATUS_CAPTURED, $tx->fresh()->status);
        $this->assertSame(InventoryReservation::STATUS_CONFIRMED, $reservation->fresh()->status);
    }

    public function test_api_refund_and_dashboard_use_authoritative_partial_and_revenue_logic(): void
    {
        [$booking, $tx] = $this->createPaidBookingWithConfirmedInventory(500.00, Booking::STATUS_UPCOMING);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/bookings/{$booking->id}/refund", [
                'amount' => 200.00,
                'gateway_refund_id' => 'rfnd_api_1',
                'reason' => 'API partial refund',
            ])
            ->assertCreated();

        $this->assertSame(Booking::PAYMENT_PARTIALLY_REFUNDED, $booking->fresh()->payment_status);
        $this->assertSame(PaymentTransaction::STATUS_PARTIALLY_REFUNDED, $tx->fresh()->status);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.metrics.gross_paid_revenue', 500)
            ->assertJsonPath('data.metrics.refunds_total', 200)
            ->assertJsonPath('data.metrics.net_revenue', 300);
    }
}
