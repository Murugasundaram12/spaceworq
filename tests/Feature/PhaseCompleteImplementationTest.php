<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\FloorTemplateMapping;
use App\Models\LayoutTemplate;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\ReserveRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceFloor;
use App\Models\WorkspaceImage;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseCompleteImplementationTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerA;
    private Provider $providerA;
    private ProviderUser $staffA;

    private User $ownerB;
    private Provider $providerB;

    private City $delhiCity;
    private WorkspaceCategory $catLongTerm;
    private WorkspaceSubcategory $subCoworking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->delhiCity = City::where('slug', 'delhi-ncr')->firstOrFail();
        $this->catLongTerm = WorkspaceCategory::where('code', WorkspaceCategory::CODE_LONG_TERM_LEASING)->firstOrFail();
        $this->subCoworking = WorkspaceSubcategory::where('category_id', $this->catLongTerm->id)->firstOrFail();

        $this->ownerA = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->ownerA->assignRole('provider_owner');

        $this->providerA = Provider::create([
            'owner_user_id' => $this->ownerA->id,
            'company_name' => 'Alpha Hub Pvt Ltd',
            'slug' => 'alpha-hub',
            'brand_name' => 'AlphaHub',
            'business_email' => 'ops@alphahub.test',
            'business_phone' => '9800001101',
            'city_id' => $this->delhiCity->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
            'verified_at' => now(),
        ]);

        $roleA = ProviderRole::create([
            'provider_id' => $this->providerA->id,
            'name' => 'Provider Owner',
            'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
            'is_system' => true,
        ]);

        $this->staffA = ProviderUser::create([
            'provider_id' => $this->providerA->id,
            'user_id' => $this->ownerA->id,
            'provider_role_id' => $roleA->id,
            'role_name' => 'Provider Owner',
            'is_owner' => true,
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);

        $this->ownerB = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->ownerB->assignRole('provider_owner');

        $this->providerB = Provider::create([
            'owner_user_id' => $this->ownerB->id,
            'company_name' => 'Beta Hub Pvt Ltd',
            'slug' => 'beta-hub',
            'brand_name' => 'BetaHub',
            'business_email' => 'ops@betahub.test',
            'business_phone' => '9800001102',
            'city_id' => $this->delhiCity->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
            'verified_at' => now(),
        ]);

        $roleB = ProviderRole::create([
            'provider_id' => $this->providerB->id,
            'name' => 'Provider Owner',
            'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
            'is_system' => true,
        ]);

        ProviderUser::create([
            'provider_id' => $this->providerB->id,
            'user_id' => $this->ownerB->id,
            'provider_role_id' => $roleB->id,
            'role_name' => 'Provider Owner',
            'is_owner' => true,
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);
    }

    private function createWorkspace(Provider $provider, User $creator, string $status = Workspace::STATUS_ACTIVE, string $approval = Workspace::APPROVAL_APPROVED, bool $published = true): Workspace
    {
        return Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $this->catLongTerm->id,
            'subcategory_id' => $this->subCoworking->id,
            'city_id' => $this->delhiCity->id,
            'created_by' => $creator->id,
            'code' => 'WS-' . strtoupper(substr(md5(uniqid()), 0, 6)),
            'slug' => 'ws-' . strtolower(substr(md5(uniqid()), 0, 6)),
            'name' => 'Connaught Place Hub ' . rand(100, 999),
            'address_line' => 'Block B, Connaught Place',
            'status' => $status,
            'approval_status' => $approval,
            'is_published' => $published,
            'total_seats' => 50,
            'available_seats' => 25,
            'total_floors' => 2,
        ]);
    }

    public function test_customer_website_enforces_kyc_visibility_city_slug_cards_and_secure_images(): void
    {
        Storage::fake('local');

        $publishedWs = $this->createWorkspace($this->providerA, $this->ownerA);
        WorkspaceListingConfig::create([
            'workspace_id' => $publishedWs->id,
            'subcategory_id' => $this->subCoworking->id,
            'price_per_month' => 9500,
            'price_per_hour' => 650,
        ]);

        $file = UploadedFile::fake()->image('hub.jpg');
        $path = "providers/{$this->providerA->id}/workspaces/{$publishedWs->id}/hub.jpg";
        Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));

        $img = WorkspaceImage::create([
            'workspace_id' => $publishedWs->id,
            'disk' => 'local',
            'storage_path' => $path,
            'original_filename' => 'hub.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        // Unverified KYC provider's workspace must NOT appear even if workspace flags are active
        $unverifiedOwner = User::factory()->create(['user_type' => User::TYPE_PROVIDER, 'status' => User::STATUS_ACTIVE]);
        $unverifiedProvider = Provider::create([
            'owner_user_id' => $unverifiedOwner->id,
            'company_name' => 'Unverified Co',
            'slug' => 'unverified-co',
            'business_email' => 'u@co.test',
            'business_phone' => '9800001199',
            'city_id' => $this->delhiCity->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_PENDING,
        ]);
        $hiddenWs = $this->createWorkspace($unverifiedProvider, $unverifiedOwner);

        $resp = $this->get(route('home'));
        $resp->assertOk();
        $content = $resp->getContent();

        $this->assertStringContainsString('data-city="delhi-ncr"', $content);
        $this->assertStringContainsString($publishedWs->name, $content);
        $this->assertStringNotContainsString($hiddenWs->name, $content);
        $this->assertStringContainsString('"citySlug":"delhi-ncr"', $content);
        $this->assertStringContainsString('"typeLabel":"' . $this->subCoworking->name . '"', $content);
        $this->assertStringContainsString('"availability":"available"', $content);
        $this->assertStringContainsString("\/api\/v1\/workspaces\/published\/{$publishedWs->id}\/images\/{$img->id}\/file", $content);
        $this->assertStringNotContainsString($path, $content);

        // Secure public image endpoint
        $this->get("/api/v1/workspaces/published/{$publishedWs->id}/images/{$img->id}/file")->assertOk();
        $this->get("/api/v1/workspaces/published/{$hiddenWs->id}/images/{$img->id}/file")->assertNotFound();
    }

    public function test_vendor_submission_eligibility_blocks_suspended_and_active_workspaces(): void
    {
        $suspendedWs = $this->createWorkspace($this->providerA, $this->ownerA, Workspace::STATUS_SUSPENDED, Workspace::APPROVAL_REJECTED, false);
        $activeWs = $this->createWorkspace($this->providerA, $this->ownerA, Workspace::STATUS_ACTIVE, Workspace::APPROVAL_APPROVED, true);
        $rejectedWs = $this->createWorkspace($this->providerA, $this->ownerA, Workspace::STATUS_REJECTED, Workspace::APPROVAL_REJECTED, false);

        $this->actingAs($this->ownerA)
            ->postJson(route('provider.workspaces.submit-review', $suspendedWs))
            ->assertStatus(422);

        $this->actingAs($this->ownerA)
            ->postJson(route('provider.workspaces.submit-review', $activeWs))
            ->assertStatus(422);

        $this->actingAs($this->ownerA)
            ->postJson(route('provider.workspaces.submit-review', $rejectedWs))
            ->assertOk();

        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $rejectedWs->fresh()->status);
    }

    public function test_vendor_private_workspace_image_preview_is_owner_scoped(): void
    {
        Storage::fake('local');
        $draftWs = $this->createWorkspace($this->providerA, $this->ownerA, Workspace::STATUS_DRAFT, Workspace::APPROVAL_PENDING, false);

        $file = UploadedFile::fake()->image('draft.jpg');
        $path = "providers/{$this->providerA->id}/workspaces/{$draftWs->id}/draft.jpg";
        Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));

        $img = WorkspaceImage::create([
            'workspace_id' => $draftWs->id,
            'disk' => 'local',
            'storage_path' => $path,
            'original_filename' => 'draft.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $this->actingAs($this->ownerA)
            ->get(route('provider.workspaces.images.show', ['workspace' => $draftWs->id, 'image' => $img->id]))
            ->assertOk();

        $this->actingAs($this->ownerB)
            ->get(route('provider.workspaces.images.show', ['workspace' => $draftWs->id, 'image' => $img->id]))
            ->assertStatus(403);
    }

    public function test_vendor_dashboard_reservations_and_reports_web_modules(): void
    {
        $wsA = $this->createWorkspace($this->providerA, $this->ownerA);
        $floorA = WorkspaceFloor::create([
            'workspace_id' => $wsA->id,
            'floor_number' => 1,
            'label' => 'Floor 1',
            'total_seats' => 20,
        ]);
        $tplA = LayoutTemplate::create([
            'provider_id' => $this->providerA->id,
            'name' => 'Open Floor Plan',
            'elements' => [['type' => 'desk', 'seats' => 20]],
            'elements_count' => 1,
            'total_seats' => 20,
            'created_by' => $this->ownerA->id,
        ]);
        FloorTemplateMapping::create([
            'provider_id' => $this->providerA->id,
            'workspace_id' => $wsA->id,
            'workspace_floor_id' => $floorA->id,
            'layout_template_id' => $tplA->id,
            'mapped_by' => $this->ownerA->id,
        ]);

        // Dashboard metrics & clean copy
        $dashResp = $this->actingAs($this->ownerA)->get(route('provider.dashboard'));
        $dashResp->assertOk();
        $dashResp->assertDontSee('Across all providers');
        $dashResp->assertSee('"mapped_templates_count":1', false);

        // Reserve request & Instant booking for Provider A + cross-provider isolation
        $customer = User::factory()->create(['user_type' => User::TYPE_CUSTOMER, 'status' => User::STATUS_ACTIVE]);

        $rr = ReserveRequest::create([
            'request_code' => 'RR-TEST01',
            'workspace_id' => $wsA->id,
            'provider_id' => $this->providerA->id,
            'customer_user_id' => $customer->id,
            'status' => 'Open',
            'requested_seats' => 5,
            'request_summary' => 'Need 5 dedicated seats',
        ]);

        $booking = Booking::create([
            'booking_reference' => 'BK-TEST01',
            'workspace_id' => $wsA->id,
            'provider_id' => $this->providerA->id,
            'customer_user_id' => $customer->id,
            'booking_date' => now()->toDateString(),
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
            'contact_name' => 'Test Booker',
            'contact_email' => 'booker@test.com',
            'contact_phone' => '9876543210',
        ]);

        // Provider A can view and manage Reserve Requests
        $this->actingAs($this->ownerA)->get(route('provider.reserve-requests.index'))->assertOk()->assertSee('RR-TEST01');
        $this->actingAs($this->ownerA)->patchJson(route('provider.reserve-requests.status', $rr), [
            'status' => 'In Progress',
            'remarks' => 'Following up',
        ])->assertOk();
        $this->assertEquals('In Progress', $rr->fresh()->status);

        $this->actingAs($this->ownerA)->postJson(route('provider.reserve-requests.assign', $rr), [
            'assigned_provider_user_id' => $this->staffA->id,
        ])->assertOk();

        // Provider B is blocked from Provider A's reserve request
        $this->actingAs($this->ownerB)->patchJson(route('provider.reserve-requests.status', $rr), [
            'status' => 'Completed',
        ])->assertStatus(403);

        // Provider A can view and manage Instant Bookings
        $this->actingAs($this->ownerA)->get(route('provider.instant-bookings.index'))->assertOk()->assertSee('BK-TEST01');
        $this->actingAs($this->ownerA)->patchJson(route('provider.instant-bookings.status', $booking), [
            'status' => Booking::STATUS_ACTIVE,
        ])->assertOk();
        $this->assertEquals(Booking::STATUS_ACTIVE, $booking->fresh()->status);

        // Provider B is blocked from Provider A's instant booking
        $this->actingAs($this->ownerB)->patchJson(route('provider.instant-bookings.status', $booking), [
            'status' => Booking::STATUS_CANCELLED,
        ])->assertStatus(403);

        // Reports & CSV Exports
        $this->actingAs($this->ownerA)->get(route('provider.reports.reserve-requests'))->assertOk()->assertSee('RR-TEST01');
        $this->actingAs($this->ownerA)->get(route('provider.reports.instant-bookings'))->assertOk()->assertSee('BK-TEST01');

        $csvRr = $this->actingAs($this->ownerA)->get(route('provider.reports.reserve-requests.export'));
        $csvRr->assertOk();
        $this->assertStringContainsString('RR-TEST01', $csvRr->streamedContent());

        $csvIb = $this->actingAs($this->ownerA)->get(route('provider.reports.instant-bookings.export'));
        $csvIb->assertOk();
        $this->assertStringContainsString('BK-TEST01', $csvIb->streamedContent());

        // Provider B CSV export must NOT contain Provider A's data
        $csvRrB = $this->actingAs($this->ownerB)->get(route('provider.reports.reserve-requests.export'));
        $csvRrB->assertOk();
        $this->assertStringNotContainsString('RR-TEST01', $csvRrB->streamedContent());
    }
}
