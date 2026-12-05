<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Provider;
use App\Models\ReserveRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningPhase5Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $owner;

    private Provider $provider;

    private Workspace $workspace;

    private City $city;

    private WorkspaceCategory $dayCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $this->city = City::query()->where('slug', 'bengaluru')->firstOrFail();
        $this->dayCategory = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $daySub = WorkspaceSubcategory::query()->where('category_id', $this->dayCategory->id)->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Phase5',
            'last_name' => 'Admin',
            'name' => 'Phase5 Admin',
            'email' => 'p5_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'SensitivePII',
            'last_name' => 'CustomerName',
            'name' => 'SensitivePII CustomerName',
            'email' => 'p5_secret_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $this->owner = User::query()->create([
            'first_name' => 'Phase5',
            'last_name' => 'Owner',
            'name' => 'Phase5 Owner',
            'email' => 'p5_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->owner->assignRole('provider_owner');

        $this->provider = Provider::query()->create([
            'owner_user_id' => $this->owner->id,
            'company_name' => 'Phase5 Spaces Ltd',
            'slug' => 'p5-spaces-' . uniqid(),
            'business_email' => $this->owner->email,
            'business_phone' => $this->owner->mobile,
            'city_id' => $this->city->id,
            'status' => Provider::STATUS_PENDING,
            'kyc_status' => Provider::KYC_PENDING,
        ]);

        $this->workspace = Workspace::query()->create([
            'provider_id' => $this->provider->id,
            'created_by' => $this->owner->id,
            'code' => 'P5-WS-01',
            'slug' => 'p5-ws-01-' . uniqid(),
            'name' => 'Phase5 Cowork Hub',
            'category_id' => $this->dayCategory->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $this->city->id,
            'address_line' => '100 Security Way',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
    }

    public function test_sec04_api_coupon_validation_enforces_percentage_bounds_and_allows_fixed(): void
    {
        // 100% percentage accepted
        $created = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'p5max100',
                'title' => 'Max 100% API Promo',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 100,
                'applicable_category_code' => WorkspaceCategory::CODE_DAY_PASS,
            ])
            ->assertCreated();

        $couponId = (int) $created->json('data.id');
        $this->assertSame('P5MAX100', $created->json('data.code'));

        // > 100%, 0, and negative rejected cleanly on API create and update
        foreach ([100.01, 150, 0, -5] as $badPct) {
            $this->actingAs($this->admin, 'sanctum')
                ->postJson('/api/v1/admin/coupons', [
                    'code' => 'P5BAD_' . str_replace(['-', '.'], '_', (string) $badPct),
                    'title' => 'Bad Pct',
                    'discount_type' => Coupon::TYPE_PERCENTAGE,
                    'discount_value' => $badPct,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['discount_value']);

            $this->actingAs($this->admin, 'sanctum')
                ->patchJson("/api/v1/admin/coupons/{$couponId}", [
                    'code' => 'P5MAX100',
                    'title' => 'Bad Update Pct',
                    'discount_type' => Coupon::TYPE_PERCENTAGE,
                    'discount_value' => $badPct,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['discount_value']);
        }

        // Fixed amount > 100 works on create and update without percentage cap interference
        $fixedResp = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'p5flat750',
                'title' => 'Flat 750 API Promo',
                'discount_type' => Coupon::TYPE_FIXED,
                'discount_value' => 750,
            ])
            ->assertCreated();

        $fixedId = (int) $fixedResp->json('data.id');
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/coupons/{$fixedId}", [
                'code' => 'P5FLAT750',
                'title' => 'Flat 900 API Promo',
                'discount_type' => Coupon::TYPE_FIXED,
                'discount_value' => 900,
            ])
            ->assertOk()
            ->assertJsonPath('data.discount_value', '900.00');
    }

    public function test_sec05_api_provider_status_and_kyc_enforce_required_if_notes(): void
    {
        // Status REJECTED / SUSPENDED require non-empty notes on API
        foreach ([Provider::STATUS_REJECTED, Provider::STATUS_SUSPENDED] as $statusRequiringNotes) {
            // Omitted notes -> 422
            $this->actingAs($this->admin, 'sanctum')
                ->patchJson("/api/v1/admin/providers/{$this->provider->id}/status", [
                    'status' => $statusRequiringNotes,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['notes']);

            // Empty & whitespace notes -> 422
            foreach (['', '   '] as $emptyNote) {
                $this->actingAs($this->admin, 'sanctum')
                    ->patchJson("/api/v1/admin/providers/{$this->provider->id}/status", [
                        'status' => $statusRequiringNotes,
                        'notes' => $emptyNote,
                    ])
                    ->assertStatus(422)
                    ->assertJsonValidationErrors(['notes']);
            }
        }

        // Same enforcement for KYC REJECTED
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/providers/{$this->provider->id}/verify-kyc", [
                'kyc_status' => Provider::KYC_REJECTED,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kyc_notes']);

        foreach (['', '   '] as $emptyNote) {
            $this->actingAs($this->admin, 'sanctum')
                ->postJson("/api/v1/admin/providers/{$this->provider->id}/verify-kyc", [
                    'kyc_status' => Provider::KYC_REJECTED,
                    'kyc_notes' => $emptyNote,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['kyc_notes']);
        }

        // Valid KYC rejection with reason succeeds
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/providers/{$this->provider->id}/verify-kyc", [
                'kyc_status' => Provider::KYC_REJECTED,
                'kyc_notes' => 'GST certificate scan is illegible.',
            ])
            ->assertOk()
            ->assertJsonPath('data.kyc_status', Provider::KYC_REJECTED);

        // Notes are optional when status is ACTIVE / PENDING or KYC is VERIFIED / PENDING
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/providers/{$this->provider->id}/verify-kyc", [
                'kyc_status' => Provider::KYC_VERIFIED,
            ])
            ->assertOk()
            ->assertJsonPath('data.kyc_status', Provider::KYC_VERIFIED);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/providers/{$this->provider->id}/status", [
                'status' => Provider::STATUS_ACTIVE,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Provider::STATUS_ACTIVE);

        // Suspension with valid reason succeeds
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/providers/{$this->provider->id}/status", [
                'status' => Provider::STATUS_SUSPENDED,
                'notes' => 'Pending fire safety renewal.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Provider::STATUS_SUSPENDED);
    }

    public function test_sec06_amenity_update_and_csv_exports_create_non_duplicate_safe_audit_logs(): void
    {
        $amenities = Amenity::query()->orderBy('id')->take(2)->get();
        $amenity = $amenities[0];
        $otherAmenity = $amenities[1];
        $originalName = $amenity->name;

        // 1. Failed amenity validation creates ZERO AuditLog entries
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/amenities/{$amenity->id}", [
                'slug' => $otherAmenity->slug,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        $this->assertSame(0, AuditLog::query()->where('action', 'admin.amenity_updated')->count());

        // 2. Successful API amenity update creates exactly 1 AuditLog with before/after metadata
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/amenities/{$amenity->id}", [
                'name' => $originalName . ' Updated API',
                'is_active' => false,
            ])
            ->assertOk();

        $apiLogs = AuditLog::query()->where('action', 'admin.amenity_updated')->get();
        $this->assertCount(1, $apiLogs);
        $log1 = $apiLogs->first();
        $this->assertSame(Amenity::class, $log1->auditable_type);
        $this->assertSame($amenity->id, $log1->auditable_id);
        $this->assertSame($originalName, $log1->metadata['before']['name'] ?? null);
        $this->assertSame($originalName . ' Updated API', $log1->metadata['after']['name'] ?? null);
        $this->assertFalse((bool) ($log1->metadata['after']['is_active'] ?? true));

        // 3. Successful Web amenity update creates 1 additional AuditLog (total 2, zero duplicates per call)
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.amenities.update', $amenity), [
                'name' => $originalName . ' Updated Web',
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $this->assertSame(2, AuditLog::query()->where('action', 'admin.amenity_updated')->count());

        // 4. Create booking & reserve request containing sensitive PII to assert it never leaks into CSV export AuditLogs
        Booking::query()->create([
            'booking_reference' => 'BK-P5-AUDIT01',
            'workspace_id' => $this->workspace->id,
            'provider_id' => $this->provider->id,
            'customer_user_id' => $this->customer->id,
            'booking_date' => now()->addDay()->toDateString(),
            'slot' => 'fullday',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'seat_count' => 2,
            'unit_price' => 500,
            'subtotal_amount' => 1000,
            'taxable_amount' => 1000,
            'tax_amount' => 180,
            'total_amount' => 1180,
            'currency' => 'INR',
            'status' => Booking::STATUS_UPCOMING,
            'payment_status' => Booking::PAYMENT_PAID,
            'contact_name' => 'SensitivePII CustomerName',
            'contact_email' => $this->customer->email,
            'contact_phone' => $this->customer->mobile,
        ]);

        ReserveRequest::query()->create([
            'request_code' => 'REQ-P5-AUDIT01',
            'workspace_id' => $this->workspace->id,
            'provider_id' => $this->provider->id,
            'customer_user_id' => $this->customer->id,
            'requested_seats' => 5,
            'move_in_date' => now()->addDays(3)->toDateString(),
            'request_summary' => 'Sensitive audit check',
            'status' => 'Open',
        ]);

        // Blocked non-admin export attempt creates 0 export audit entries
        $this->actingAs($this->customer, 'web')
            ->get(route('admin.reports.bookings.export'))
            ->assertStatus(403);
        $this->assertSame(0, AuditLog::query()->where('action', 'admin.report_exported')->count());

        // All 3 Admin CSV exports create 1 safe AuditLog each with filter metadata & zero CSV row/PII content
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.reports.bookings.export', [
                'city_id' => $this->city->id,
                'category_id' => $this->dayCategory->id,
                'status' => Booking::STATUS_UPCOMING,
                'q' => 'SensitivePII',
            ]))
            ->assertOk()
            ->streamedContent();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.reports.reserve-requests.export', [
                'city' => 'Bengaluru',
            ]))
            ->assertOk()
            ->streamedContent();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.reports.inventory.export', [
                'category' => 'Day Pass',
            ]))
            ->assertOk()
            ->streamedContent();

        $exportLogs = AuditLog::query()->where('action', 'admin.report_exported')->orderBy('id')->get();
        $this->assertCount(3, $exportLogs);

        $this->assertSame('bookings', $exportLogs[0]->metadata['report_type'] ?? null);
        $this->assertSame($this->city->id, $exportLogs[0]->metadata['filters']['city_id'] ?? null);
        $this->assertSame($this->dayCategory->id, $exportLogs[0]->metadata['filters']['category_id'] ?? null);
        $this->assertSame(Booking::STATUS_UPCOMING, $exportLogs[0]->metadata['filters']['status'] ?? null);
        $this->assertSame(1, $exportLogs[0]->metadata['row_count'] ?? null);

        $this->assertSame('reserve_requests', $exportLogs[1]->metadata['report_type'] ?? null);
        $this->assertSame('Bengaluru', $exportLogs[1]->metadata['filters']['city'] ?? null);

        $this->assertSame('inventory', $exportLogs[2]->metadata['report_type'] ?? null);
        $this->assertSame('Day Pass', $exportLogs[2]->metadata['filters']['category'] ?? null);

        // Ensure zero PII or CSV row contents appear in export audit metadata
        foreach ($exportLogs as $expLog) {
            $encoded = json_encode($expLog->metadata);
            $this->assertStringNotContainsString('SensitivePII', (string) $encoded);
            $this->assertStringNotContainsString($this->customer->email, (string) $encoded);
            $this->assertStringNotContainsString('BK-P5-AUDIT01', (string) $encoded);
            $this->assertStringNotContainsString('REQ-P5-AUDIT01', (string) $encoded);
        }
    }
}
