<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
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

class CsvExportFiltersBiz04Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private City $bengaluru;

    private City $mumbai;

    private WorkspaceCategory $dayPassCat;

    private WorkspaceCategory $meetingCat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $this->bengaluru = City::query()->where('slug', 'bengaluru')->firstOrFail();
        $this->mumbai = City::query()->where('slug', 'mumbai')->firstOrFail();
        $this->dayPassCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $this->meetingCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_MEETINGS_EVENTS)->firstOrFail();

        $daySub = WorkspaceSubcategory::query()->where('category_id', $this->dayPassCat->id)->firstOrFail();
        $meetSub = WorkspaceSubcategory::query()->where('category_id', $this->meetingCat->id)->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Filter',
            'last_name' => 'Admin',
            'name' => 'Filter Admin',
            'email' => 'biz04_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $customer = User::query()->create([
            'first_name' => 'Report',
            'last_name' => 'Customer',
            'name' => 'Report Customer',
            'email' => 'biz04_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);

        $owner = User::query()->create([
            'first_name' => 'Report',
            'last_name' => 'Owner',
            'name' => 'Report Owner',
            'email' => 'biz04_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);

        $provider = Provider::query()->create([
            'owner_user_id' => $owner->id,
            'company_name' => 'Filter Test Coworks',
            'slug' => 'filter-test-' . uniqid(),
            'business_email' => $owner->email,
            'business_phone' => $owner->mobile,
            'city_id' => $this->bengaluru->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        // WS 1: Bengaluru + Day Pass (with formula-like name to verify CsvSanitizer remains active)
        $wsBlrDay = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'BLR-DAY-01',
            'slug' => 'blr-day-01',
            'name' => '=SUM(1,1) Blr DayHub',
            'category_id' => $this->dayPassCat->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $this->bengaluru->id,
            'address_line' => 'Indiranagar',
            'total_floors' => 1,
            'total_seats' => 20,
            'available_seats' => 20,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);

        // WS 2: Bengaluru + Meetings & Events
        $wsBlrMeet = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'BLR-MTG-02',
            'slug' => 'blr-mtg-02',
            'name' => 'Blr Meeting Studio',
            'category_id' => $this->meetingCat->id,
            'subcategory_id' => $meetSub->id,
            'city_id' => $this->bengaluru->id,
            'address_line' => 'Koramangala',
            'total_floors' => 1,
            'total_seats' => 12,
            'available_seats' => 12,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);

        // WS 3: Mumbai + Day Pass (Draft status + older booking date)
        $wsBomDay = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'BOM-DAY-03',
            'slug' => 'bom-day-03',
            'name' => 'Mumbai Marine Hub',
            'category_id' => $this->dayPassCat->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $this->mumbai->id,
            'address_line' => 'BKC',
            'total_floors' => 1,
            'total_seats' => 30,
            'available_seats' => 30,
            'status' => Workspace::STATUS_INACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => false,
        ]);

        foreach ([
            ['BK-BLR-DAY', $wsBlrDay, now()->addDays(2)->toDateString(), Booking::STATUS_UPCOMING],
            ['BK-BLR-MTG', $wsBlrMeet, now()->addDays(5)->toDateString(), Booking::STATUS_COMPLETED],
            ['BK-BOM-DAY', $wsBomDay, now()->addDays(15)->toDateString(), Booking::STATUS_UPCOMING],
        ] as [$ref, $ws, $date, $status]) {
            Booking::query()->create([
                'booking_reference' => $ref,
                'workspace_id' => $ws->id,
                'provider_id' => $provider->id,
                'customer_user_id' => $customer->id,
                'booking_date' => $date,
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
                'status' => $status,
                'payment_status' => Booking::PAYMENT_PAID,
                'contact_name' => 'Report Customer',
                'contact_email' => $customer->email,
                'contact_phone' => $customer->mobile,
            ]);
        }

        foreach ([
            ['REQ-BLR-DAY', $wsBlrDay, 'Open'],
            ['REQ-BLR-MTG', $wsBlrMeet, 'Completed'],
            ['REQ-BOM-DAY', $wsBomDay, 'Open'],
        ] as [$code, $ws, $status]) {
            ReserveRequest::query()->create([
                'request_code' => $code,
                'workspace_id' => $ws->id,
                'provider_id' => $provider->id,
                'customer_user_id' => $customer->id,
                'requested_seats' => 5,
                'move_in_date' => now()->addDays(7)->toDateString(),
                'request_summary' => 'Filter test',
                'status' => $status,
            ]);
        }
    }

    public function test_bookings_and_reserve_and_inventory_csv_exports_honor_city_filter(): void
    {
        // 1. Bookings Export by city_id = Mumbai
        $bomBookings = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export', ['city_id' => $this->mumbai->id]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $bomBookings);
        $this->assertSame('BK-BOM-DAY', $bomBookings[1][0]);

        // 2. Bookings Export by city name = Bengaluru
        $blrBookings = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export', ['city' => 'Bengaluru']))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(3, $blrBookings);
        $refs = [$blrBookings[1][0], $blrBookings[2][0]];
        sort($refs);
        $this->assertSame(['BK-BLR-DAY', 'BK-BLR-MTG'], $refs);

        // 3. Reserve Requests Export by city
        $bomReserve = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.reserve-requests.export', ['city' => 'Mumbai']))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $bomReserve);
        $this->assertSame('REQ-BOM-DAY', $bomReserve[1][0]);

        // 4. Inventory Export by city
        $bomInventory = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.inventory.export', ['city_id' => $this->mumbai->id]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $bomInventory);
        $this->assertSame('BOM-DAY-03', $bomInventory[1][0]);
    }

    public function test_csv_exports_honor_category_and_combined_city_category_filters(): void
    {
        // Category filter only (Meetings & Events -> only WS 2)
        $mtgBookings = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export', ['category' => $this->meetingCat->name]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $mtgBookings);
        $this->assertSame('BK-BLR-MTG', $mtgBookings[1][0]);

        $dayInventory = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.inventory.export', ['category_id' => $this->dayPassCat->id]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(3, $dayInventory);
        $codes = [$dayInventory[1][0], $dayInventory[2][0]];
        sort($codes);
        $this->assertSame(['BLR-DAY-01', 'BOM-DAY-03'], $codes);

        // Combined City + Category filter (Bengaluru + Day Pass -> only WS 1, NOT WS 2 or WS 3!)
        $combinedBookings = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export', [
                    'city_id' => $this->bengaluru->id,
                    'category_id' => $this->dayPassCat->id,
                ]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $combinedBookings);
        $this->assertSame('BK-BLR-DAY', $combinedBookings[1][0]);
        // CsvSanitizer protection preserved on Workspace Name (=SUM(1,1)...)
        $this->assertSame("'=SUM(1,1) Blr DayHub", $combinedBookings[1][2]);

        $combinedReserve = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.reserve-requests.export', [
                    'city' => 'Bengaluru',
                    'category' => 'Day Pass',
                ]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $combinedReserve);
        $this->assertSame('REQ-BLR-DAY', $combinedReserve[1][0]);

        $combinedInventory = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.inventory.export', [
                    'city' => 'Bengaluru',
                    'category' => 'Day Pass',
                ]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $combinedInventory);
        $this->assertSame('BLR-DAY-01', $combinedInventory[1][0]);
        $this->assertSame("'=SUM(1,1) Blr DayHub", $combinedInventory[1][1]);
    }

    public function test_date_range_status_and_unfiltered_exports_and_view_data_attributes(): void
    {
        // Date range + status filters still work cleanly alongside City/Category
        $dateFiltered = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export', [
                    'from_date' => now()->addDays(4)->toDateString(),
                    'to_date' => now()->addDays(10)->toDateString(),
                    'status' => Booking::STATUS_COMPLETED,
                ]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $dateFiltered);
        $this->assertSame('BK-BLR-MTG', $dateFiltered[1][0]);

        $statusInventory = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.inventory.export', ['status' => Workspace::STATUS_INACTIVE]))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(2, $statusInventory);
        $this->assertSame('BOM-DAY-03', $statusInventory[1][0]);

        // Unfiltered export returns all 3 rows + header row = 4 lines
        $allBookings = $this->parseCsv(
            $this->actingAs($this->admin, 'web')
                ->get(route('admin.reports.bookings.export'))
                ->assertOk()
                ->streamedContent()
        );
        $this->assertCount(4, $allBookings);

        // Listing matches filtered query too and renders data-city-id / data-category-id attributes
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.reports.bookings', ['city_id' => $this->mumbai->id]))
            ->assertOk()
            ->assertSee('BK-BOM-DAY')
            ->assertDontSee('BK-BLR-MTG')
            ->assertSee('data-city-id="' . $this->bengaluru->id . '"', false)
            ->assertSee('data-category-id="' . $this->dayPassCat->id . '"', false);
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
}
