<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Booking;
use App\Models\City;
use App\Models\Locality;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\ReserveRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $owner;

    private Provider $provider;

    private Workspace $workspace;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $this->city = City::query()->where('slug', 'bengaluru')->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Sec',
            'last_name' => 'Admin',
            'name' => 'Sec Admin',
            'email' => 'sec_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'Sec',
            'last_name' => 'Customer',
            'name' => 'Sec Customer',
            'email' => 'sec_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $this->owner = User::query()->create([
            'first_name' => 'Sec',
            'last_name' => 'Owner',
            'name' => 'Sec Owner',
            'email' => 'sec_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->owner->assignRole('provider_owner');

        $this->provider = Provider::query()->create([
            'owner_user_id' => $this->owner->id,
            'company_name' => 'Sec Safe Spaces Pvt Ltd',
            'slug' => 'sec-safe-' . uniqid(),
            'business_email' => $this->owner->email,
            'business_phone' => $this->owner->mobile,
            'city_id' => $this->city->id,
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

        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $this->workspace = Workspace::query()->create([
            'provider_id' => $this->provider->id,
            'created_by' => $this->owner->id,
            'code' => 'SEC-WS-' . uniqid(),
            'slug' => 'sec-ws-' . uniqid(),
            'name' => 'Sec Audit Hub',
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $this->city->id,
            'address_line' => '10 Security Blvd',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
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
    }

    public function test_sec01_non_admins_blocked_and_granular_admin_permissions_enforced(): void
    {
        // Non-admin users receive 403 across Web and API admin routes
        foreach ([$this->customer, $this->owner] as $nonAdmin) {
            $this->actingAs($nonAdmin, 'web')->get(route('admin.customers.index'))->assertStatus(403);
            $this->actingAs($nonAdmin, 'web')->get(route('admin.reports.bookings'))->assertStatus(403);
            $this->actingAs($nonAdmin, 'web')->get(route('admin.reports.bookings.export'))->assertStatus(403);
            $this->actingAs($nonAdmin, 'web')->get(route('admin.reports.reserve-requests.export'))->assertStatus(403);
            $this->actingAs($nonAdmin, 'web')->get(route('admin.reports.inventory.export'))->assertStatus(403);
            $this->actingAs($nonAdmin, 'sanctum')->getJson('/api/v1/admin/customers')->assertStatus(403);
        }

        // Full Super Admin can access dashboard, customers, and all three report exports
        $this->actingAs($this->admin, 'web')->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.reports.bookings.export'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.reports.reserve-requests.export'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.reports.inventory.export'))->assertOk();

        // Restrict role to ONLY admin.read: dashboard OK, reports & exports & customers 403
        $superRole = Role::findByName('super_admin', 'web');
        $superRole->syncPermissions(['admin.read']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.customers.index'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.bookings'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.bookings.export'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.reserve-requests.export'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.inventory.export'))->assertStatus(403);

        // With ONLY admin.providers.manage: providers OK, customers 403 (fixes Web vs API mismatch)
        $superRole->syncPermissions(['admin.providers.manage']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.providers.index'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.customers.index'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.customers.show', $this->customer))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->patch(route('admin.customers.status', $this->customer), ['status' => 'SUSPENDED'])->assertStatus(403);

        // With admin.bookings.manage: customers + booking/reserve exports OK, inventory export 403
        $superRole->syncPermissions(['admin.bookings.manage']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.bookings.export'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.reserve-requests.export'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.inventory.export'))->assertStatus(403);

        // With admin.workspaces.approve: inventory report & export OK, booking export & customers 403
        $superRole->syncPermissions(['admin.workspaces.approve']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.inventory'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.inventory.export'))->assertOk();
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.reports.bookings.export'))->assertStatus(403);
        $this->actingAs($this->admin->fresh(), 'web')->get(route('admin.customers.index'))->assertStatus(403);
    }

    public function test_sec02_csv_exports_neutralize_formula_injection_and_preserve_valid_data(): void
    {
        $evilProvider = Provider::query()->create([
            'owner_user_id' => $this->owner->id,
            'company_name' => "=CMD|'/C calc'!A0",
            'slug' => 'evil-prov-' . uniqid(),
            'business_email' => 'evilprov@spaceworq.test',
            'business_phone' => '9876543211',
            'city_id' => $this->city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $evilCustomer = User::query()->create([
            'first_name' => '  =HYPERLINK',
            'last_name' => 'Victim',
            'name' => "\t@SUM(1+1)",
            'email' => 'evil_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '95' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);

        $cat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::query()->where('category_id', $cat->id)->firstOrFail();

        $evilWorkspace = Workspace::query()->create([
            'provider_id' => $evilProvider->id,
            'created_by' => $this->owner->id,
            'code' => '+1+1',
            'slug' => 'evil-ws-' . uniqid(),
            'name' => "  -2+3",
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $this->city->id,
            'address_line' => '100 Injection Lane',
            'total_floors' => 1,
            'total_seats' => 10,
            'available_seats' => 10,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);

        Booking::query()->create([
            'booking_reference' => 'BK-CSV01',
            'workspace_id' => $evilWorkspace->id,
            'provider_id' => $evilProvider->id,
            'customer_user_id' => $evilCustomer->id,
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
            'contact_name' => "\n-9+10",
            'contact_email' => $evilCustomer->email,
            'contact_phone' => '9876543210',
        ]);

        ReserveRequest::query()->create([
            'request_code' => 'REQ-CSV01',
            'workspace_id' => $evilWorkspace->id,
            'provider_id' => $evilProvider->id,
            'customer_user_id' => $evilCustomer->id,
            'requested_seats' => 5,
            'move_in_date' => now()->addDays(5)->toDateString(),
            'request_summary' => 'Need space',
            'status' => 'Open',
        ]);

        // 1. Admin Bookings CSV Export
        $bookingsResp = $this->actingAs($this->admin, 'web')->get(route('admin.reports.bookings.export'))->assertOk();
        $bookingRows = $this->parseCsv($bookingsResp->streamedContent());
        $this->assertGreaterThanOrEqual(2, count($bookingRows));
        $bookingRow = $bookingRows[1];
        $this->assertCount(13, $bookingRow);
        $this->assertSame('BK-CSV01', $bookingRow[0]);
        $this->assertSame("'=CMD|'/C calc'!A0", $bookingRow[1]);
        $this->assertSame("'  -2+3", $bookingRow[2]);
        $this->assertSame('Bengaluru', $bookingRow[3]);
        $this->assertSame("'\n-9+10", $bookingRow[5]);
        $this->assertSame('1180.00', $bookingRow[9]);

        // 2. Admin Reserve Requests CSV Export
        $reserveResp = $this->actingAs($this->admin, 'web')->get(route('admin.reports.reserve-requests.export'))->assertOk();
        $reserveRows = $this->parseCsv($reserveResp->streamedContent());
        $this->assertCount(10, $reserveRows[1]);
        $this->assertSame('REQ-CSV01', $reserveRows[1][0]);
        $this->assertSame("'=CMD|'/C calc'!A0", $reserveRows[1][1]);
        $this->assertSame("'  -2+3", $reserveRows[1][2]);
        $this->assertSame("'\t@SUM(1+1)", $reserveRows[1][5]);

        // 3. Admin Inventory CSV Export
        $invResp = $this->actingAs($this->admin, 'web')->get(route('admin.reports.inventory.export'))->assertOk();
        $invRows = $this->parseCsv($invResp->streamedContent());
        $this->assertSame("'+1+1", $invRows[1][0]);
        $this->assertSame("'  -2+3", $invRows[1][1]);
        $this->assertSame("'=CMD|'/C calc'!A0", $invRows[1][2]);
        $this->assertSame('Bengaluru', $invRows[1][3]);

        // 4. Provider CSV Exports (scoped to $this->provider) also sanitize payloads consistently
        Booking::query()->create([
            'booking_reference' => 'BK-PRV-CSV01',
            'workspace_id' => $this->workspace->id,
            'provider_id' => $this->provider->id,
            'customer_user_id' => $evilCustomer->id,
            'booking_date' => now()->addDay()->toDateString(),
            'slot' => 'fullday',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'seat_count' => 1,
            'unit_price' => 500,
            'subtotal_amount' => 500,
            'taxable_amount' => 500,
            'tax_amount' => 90,
            'total_amount' => 590,
            'currency' => 'INR',
            'status' => Booking::STATUS_UPCOMING,
            'payment_status' => Booking::PAYMENT_PAID,
            'contact_name' => '+SUM(A1:A2)',
            'contact_email' => $evilCustomer->email,
            'contact_phone' => '9876543210',
        ]);

        $provBookingCsv = $this->actingAs($this->owner, 'web')->get(route('provider.reports.instant-bookings.export'))->assertOk()->streamedContent();
        $provRows = $this->parseCsv($provBookingCsv);
        $this->assertSame('BK-PRV-CSV01', $provRows[1][0]);
        $this->assertSame("'+SUM(A1:A2)", $provRows[1][3]);
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function parseCsv(string $csv): array
    {
        $rows = [];
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $csv);
        rewind($handle);
        while (($parsed = fgetcsv($handle)) !== false) {
            $rows[] = $parsed;
        }
        fclose($handle);

        return $rows;
    }

    public function test_sec03_master_data_duplicate_slugs_and_constraints_return_clean_validation_errors(): void
    {
        // 1. Duplicate auto-generated City slug (Bengaluru already exists from MasterDataSeeder)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.cities.store'), [
                'name' => 'Bengaluru',
                'state' => 'Karnataka',
            ])
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/cities', [
                'name' => 'Bengaluru',
                'slug' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        // Non-alphanumeric city name rejected cleanly
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/cities', [
                'name' => '!!!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        // 2. Composite Locality (city_id, slug) duplicate fails cleanly with 422, while different city succeeds
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/localities', [
                'city_id' => $this->city->id,
                'name' => 'MG Road',
            ])
            ->assertCreated();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.localities.store'), [
                'city_id' => $this->city->id,
                'name' => 'MG Road',
            ])
            ->assertSessionHasErrors('slug');

        $mumbai = City::query()->where('slug', 'mumbai')->firstOrFail();
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/localities', [
                'city_id' => $mumbai->id,
                'name' => 'MG Road',
            ])
            ->assertCreated();

        // 3. Category: empty/omitted default_booking_mode defaults safely instead of NOT NULL DB error; invalid value fails 422
        $catResp = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'code' => 'studio_pod',
                'name' => 'Studio Pods',
                'default_booking_mode' => '',
                'sort_order' => null,
            ])
            ->assertCreated();
        $this->assertSame('STUDIO_POD', $catResp->json('data.code'));
        $this->assertSame('reserve_request', $catResp->json('data.default_booking_mode'));

        // Lowercase duplicate code rejected with clean 422
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'code' => 'studio_pod',
                'name' => 'Duplicate Studio',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.categories.store'), [
                'code' => 'BAD_MODE_CAT',
                'name' => 'Bad Mode',
                'default_booking_mode' => 'unsupported_mode',
            ])
            ->assertSessionHasErrors('default_booking_mode');

        // 4. Subcategory: null sort_order handled safely and lowercase duplicate code rejected cleanly
        $catId = (int) $catResp->json('data.id');
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/subcategories', [
                'category_id' => $catId,
                'code' => 'pod_single',
                'name' => 'Single Pod',
                'sort_order' => null,
            ])
            ->assertCreated();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.subcategories.store'), [
                'category_id' => $catId,
                'code' => 'pod_single',
                'name' => 'Duplicate Pod',
            ])
            ->assertSessionHasErrors('code');

        // 5. Amenity: duplicate auto-generated slug returns 422 and preserves existing pivot relationships
        $amenity = Amenity::query()->firstOrFail();
        $this->workspace->amenities()->sync([$amenity->id]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.amenities.store'), [
                'name' => $amenity->name,
            ])
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/amenities', [
                'name' => $amenity->name,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        // Updating existing amenity preserves ID and workspace pivot relation
        $this->actingAs($this->admin, 'web')
            ->patch(route('admin.amenities.update', $amenity), [
                'name' => $amenity->name . ' Pro',
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $this->assertTrue($this->workspace->fresh()->amenities->contains('id', $amenity->id));
    }
}
