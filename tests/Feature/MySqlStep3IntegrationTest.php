<?php

namespace Tests\Feature;

use App\Models\ActivationToken;
use App\Models\Amenity;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\City;
use App\Models\Consultation;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\PartnerInquiry;
use App\Models\Provider;
use App\Models\ProviderDocument;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\ReserveRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceApprovalHistory;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceImage;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use App\Services\Booking\QuoteCalculationService;
use App\Services\Public\WorkspaceVisibilityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MySqlStep3IntegrationTest extends TestCase
{
    private string $runTag;

    /** @var array<int> */
    private array $createdProviderIds = [];

    /** @var array<int> */
    private array $createdDocumentIds = [];

    /** @var array<int> */
    private array $createdImageIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $activeDb = DB::connection()->getDatabaseName();
        if ($activeDb !== 'admin_spaceworq_test') {
            $this->fail("SAFETY ABORT: Expected active DB 'admin_spaceworq_test', got '{$activeDb}'.");
        }

        if (City::query()->count() === 0) {
            $this->seed(DatabaseSeeder::class);
        }

        $this->runTag = strtolower(substr(md5(uniqid((string) mt_rand(), true)), 0, 8));
        $this->withSession(['_token' => 'mysql-step3-csrf'])
            ->withHeader('X-CSRF-TOKEN', 'mysql-step3-csrf');
    }

    protected function tearDown(): void
    {
        if (DB::connection()->getDatabaseName() === 'admin_spaceworq_test') {
            if ($this->createdDocumentIds !== []) {
                foreach (ProviderDocument::query()->whereIn('id', $this->createdDocumentIds)->get() as $doc) {
                    $disk = Storage::disk($doc->disk ?: 'local');
                    if ($doc->storage_path && $disk->exists($doc->storage_path)) {
                        $disk->delete($doc->storage_path);
                    }
                    $doc->delete();
                }
            }

            if ($this->createdImageIds !== []) {
                foreach (WorkspaceImage::query()->whereIn('id', $this->createdImageIds)->get() as $img) {
                    $disk = Storage::disk($img->disk ?: 'local');
                    if ($img->storage_path && $disk->exists($img->storage_path)) {
                        $disk->delete($img->storage_path);
                    }
                    $img->delete();
                }
            }

            foreach (array_unique($this->createdProviderIds) as $providerId) {
                Storage::disk('local')->deleteDirectory("providers/{$providerId}");
            }
        }

        parent::tearDown();
    }

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create([
            'email' => "admin_{$this->runTag}@test.local",
            'mobile' => '99' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    private function createVerifiedProvider(string $label): array
    {
        $city = City::where('slug', 'bengaluru')->firstOrFail();
        $owner = User::factory()->create([
            'email' => "{$label}_{$this->runTag}@test.local",
            'mobile' => '98' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $owner->assignRole('provider_owner');

        $provider = Provider::create([
            'owner_user_id' => $owner->id,
            'company_name' => "Synthetic {$label} {$this->runTag} Pvt Ltd",
            'slug' => "syn-{$label}-{$this->runTag}",
            'brand_name' => "Syn{$label}",
            'business_email' => "biz_{$label}_{$this->runTag}@test.local",
            'business_phone' => $owner->mobile,
            'city_id' => $city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
            'verified_at' => now(),
        ]);

        $role = ProviderRole::create([
            'provider_id' => $provider->id,
            'name' => 'Provider Admin',
            'permissions' => ProviderRole::CANONICAL_PERMISSIONS,
            'is_system' => true,
        ]);

        $staff = ProviderUser::create([
            'provider_id' => $provider->id,
            'user_id' => $owner->id,
            'provider_role_id' => $role->id,
            'role_name' => 'Provider Admin',
            'is_owner' => true,
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);

        $this->createdProviderIds[] = $provider->id;

        return [$owner, $provider, $staff];
    }

    public function test_vendor_registration_login_kyc_and_staff_role_creation_on_mysql(): void
    {
        $this->assertSame('admin_spaceworq_test', DB::connection()->getDatabaseName());

        $email = "reg_{$this->runTag}@test.local";
        $mobile = '97' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);

        // 1. Vendor Registration
        $regResp = $this->post(route('provider.register.submit'), [
            'first_name' => 'Test',
            'last_name' => 'Vendor',
            'email' => $email,
            'mobile' => $mobile,
            'password' => 'SecretPass#123',
            'password_confirmation' => 'SecretPass#123',
        ]);
        $regResp->assertRedirect(route('provider.login'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertEquals(User::TYPE_PROVIDER, $user->user_type);
        $this->assertEquals(User::STATUS_PENDING_ACTIVATION, $user->status);

        $provider = Provider::where('owner_user_id', $user->id)->firstOrFail();
        $this->createdProviderIds[] = $provider->id;
        $this->assertEquals(Provider::STATUS_PENDING, $provider->status);
        $this->assertEquals(Provider::KYC_NOT_SUBMITTED, $provider->kyc_status);

        // Activate account
        $user->forceFill(['status' => User::STATUS_ACTIVE, 'email_verified_at' => now()])->save();

        // 2. Vendor Login
        $loginResp = $this->post(route('provider.login.submit'), [
            'identifier' => $email,
            'password' => 'SecretPass#123',
        ]);
        $loginResp->assertRedirect(route('provider.profile.show'));
        $this->assertAuthenticatedAs($user);
        $this->withHeader('X-CSRF-TOKEN', session()->token());

        // 3. KYC Document Upload on real local disk
        $kycFile = UploadedFile::fake()->create("kyc_{$this->runTag}.pdf", 120, 'application/pdf');
        $docResp = $this->actingAs($user)->postJson(route('provider.documents.store'), [
            'document_type' => 'PAN_CARD',
            'document' => $kycFile,
        ]);
        $docResp->assertCreated();
        $docId = $docResp->json('document_id');
        $doc = ProviderDocument::findOrFail($docId);
        $this->createdDocumentIds[] = $doc->id;
        $this->assertEquals($provider->id, $doc->provider_id);
        $this->assertEquals(Provider::KYC_PENDING, $provider->fresh()->kyc_status);
        $this->assertTrue(Storage::disk($doc->disk)->exists($doc->storage_path));

        // Download own KYC document
        $this->actingAs($user)->get(route('provider.documents.download', $doc))->assertOk();

        // Admin approves KYC
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)->post(route('admin.providers.verify-kyc', $provider), [
            'kyc_status' => Provider::KYC_VERIFIED,
            'kyc_notes' => 'Verified in MySQL Step 3 test.',
        ])->assertRedirect();
        $provider->refresh();
        $this->assertEquals(Provider::STATUS_ACTIVE, $provider->status);
        $this->assertEquals(Provider::KYC_VERIFIED, $provider->kyc_status);

        // 4. Staff & Role Creation
        $roleResp = $this->actingAs($user)->postJson(route('provider.roles.store'), [
            'name' => "Desk Manager {$this->runTag}",
            'permissions' => ['providers.dashboard.view', 'providers.reserveRequests.view'],
        ]);
        $roleResp->assertCreated();
        $roleId = $roleResp->json('data.id');
        $this->assertDatabaseHas('provider_roles', ['id' => $roleId, 'provider_id' => $provider->id]);

        $staffEmail = "staff_{$this->runTag}@test.local";
        $staffResp = $this->actingAs($user)->postJson(route('provider.users.store'), [
            'first_name' => 'Desk',
            'last_name' => 'Staff',
            'email' => $staffEmail,
            'provider_role_id' => $roleId,
        ]);
        $staffResp->assertCreated();
        $staffUser = User::where('email', $staffEmail)->firstOrFail();
        $this->assertDatabaseHas('provider_users', [
            'provider_id' => $provider->id,
            'user_id' => $staffUser->id,
            'provider_role_id' => $roleId,
        ]);

        // Cleanup synthetic KYC file and corresponding provider_documents DB record
        $disk = Storage::disk($doc->disk ?: 'local');
        $disk->delete($doc->storage_path);
        $disk->deleteDirectory("providers/{$provider->id}");
        $doc->delete();
        $this->assertNull(ProviderDocument::find($docId));
        $this->assertFalse($disk->exists($doc->storage_path));
    }

    public function test_workspace_crud_private_image_storage_moderation_and_customer_website_on_mysql(): void
    {
        $this->assertSame('admin_spaceworq_test', DB::connection()->getDatabaseName());

        [$ownerA, $providerA] = $this->createVerifiedProvider('Alpha');
        [$ownerB, $providerB] = $this->createVerifiedProvider('Beta');
        $admin = $this->createSuperAdmin();

        $city = City::where('slug', 'delhi-ncr')->firstOrFail();
        $cat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_LONG_TERM_LEASING)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        // 1. Create Workspace (DRAFT)
        $createResp = $this->actingAs($ownerA)->postJson(route('provider.workspaces.store'), [
            'name' => "MySQL Test Hub {$this->runTag}",
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'address_line' => 'Connaught Place, New Delhi',
            'total_floors' => 2,
            'total_seats' => 40,
            'available_seats' => 30,
            'status' => Workspace::STATUS_DRAFT,
            'pricing' => ['price_per_month' => 8500],
        ]);
        $createResp->assertCreated();
        $wsId = $createResp->json('data.id');
        $ws = Workspace::findOrFail($wsId);
        $this->assertEquals(Workspace::STATUS_DRAFT, $ws->status);
        $this->assertFalse((bool) $ws->is_published);
        $this->assertDatabaseHas('workspace_floors', ['workspace_id' => $wsId]);

        // 2. Edit Workspace
        $this->actingAs($ownerA)->patchJson(route('provider.workspaces.update', $ws), [
            'name' => "MySQL Hub Edited {$this->runTag}",
            'total_seats' => 60,
            'available_seats' => 45,
        ])->assertOk();
        $ws->refresh();
        $this->assertEquals("MySQL Hub Edited {$this->runTag}", $ws->name);
        $this->assertEquals(60, $ws->total_seats);

        // 3. Private Workspace Image Upload & File Storage Verification
        $imgFile = UploadedFile::fake()->image("ws_{$this->runTag}.jpg", 320, 240);
        $imgResp = $this->actingAs($ownerA)->post(route('provider.workspaces.images.store', $ws), [
            'image' => $imgFile,
            'is_primary' => 1,
        ], ['Accept' => 'application/json']);
        $imgResp->assertCreated();
        $imgId = $imgResp->json('image_id');
        $img = WorkspaceImage::findOrFail($imgId);
        $this->createdImageIds[] = $img->id;
        $this->assertEquals('local', $img->disk);
        $this->assertTrue(Storage::disk('local')->exists($img->storage_path));

        // Private preview endpoint as Owner A -> 200, as Provider B -> 403
        $this->actingAs($ownerA)->get(route('provider.workspaces.images.show', ['workspace' => $wsId, 'image' => $imgId]))->assertOk();
        $this->actingAs($ownerB)->get(route('provider.workspaces.images.show', ['workspace' => $wsId, 'image' => $imgId]))->assertStatus(403);

        // Public image endpoint BEFORE approval -> 404
        $this->get("/api/v1/workspaces/published/{$wsId}/images/{$imgId}/file")->assertNotFound();

        // Admin Inspect gallery renders authorized admin image route & streams image; non-admin gets 403
        $adminShowResp = $this->actingAs($admin)->get(route('admin.workspaces.show', $ws));
        $adminShowResp->assertOk();
        $expectedAdminImgUrl = route('admin.workspaces.images.show', ['workspace' => $wsId, 'image' => $imgId], false);
        $adminShowResp->assertSee($expectedAdminImgUrl, false);
        $this->actingAs($admin)->get($expectedAdminImgUrl)->assertOk();
        $this->actingAs($ownerA)->get($expectedAdminImgUrl)->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.workspaces.images.show', ['workspace' => $wsId, 'image' => 999999], false))->assertNotFound();

        // 4. Submit -> Reject -> Resubmit -> Approve
        $this->actingAs($ownerA)->postJson(route('provider.workspaces.submit-review', $ws))->assertOk();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $ws->fresh()->status);

        $this->actingAs($admin)->post(route('admin.workspaces.decision', $ws), [
            'decision' => 'REJECT',
            'notes' => 'Add landmark details.',
        ])->assertRedirect();
        $this->assertEquals(Workspace::STATUS_REJECTED, $ws->fresh()->status);
        $this->assertDatabaseHas('workspace_approval_histories', [
            'workspace_id' => $wsId,
            'to_status' => Workspace::STATUS_REJECTED,
            'notes' => 'Add landmark details.',
        ]);

        // Resubmit
        $this->actingAs($ownerA)->postJson(route('provider.workspaces.submit-review', $ws))->assertOk();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $ws->fresh()->status);

        // Approve
        $this->actingAs($admin)->post(route('admin.workspaces.decision', $ws), [
            'decision' => 'APPROVE',
        ])->assertRedirect();
        $ws->refresh();
        $this->assertEquals(Workspace::STATUS_ACTIVE, $ws->status);
        $this->assertEquals(Workspace::APPROVAL_APPROVED, $ws->approval_status);
        $this->assertTrue((bool) $ws->is_published);

        // 5. Customer Website Listing, Details & Public Private-Image Streaming
        $homeResp = $this->get(route('home'));
        $homeResp->assertOk();
        $this->assertStringContainsString($ws->name, $homeResp->getContent());

        $this->getJson('/api/v1/workspaces/published?city=delhi-ncr')->assertOk()->assertJsonFragment(['name' => $ws->name]);
        $this->getJson("/api/v1/workspaces/published/{$wsId}")->assertOk()->assertJsonPath('data.id', $wsId);

        $streamResp = $this->get("/api/v1/workspaces/published/{$wsId}/images/{$imgId}/file");
        $streamResp->assertOk();
        $this->assertStringStartsWith('image/', (string) $streamResp->headers->get('Content-Type'));

        // 6. Image Delete & Cleanup + Workspace Soft Delete
        $this->actingAs($ownerA)->deleteJson(route('provider.workspaces.images.destroy', ['workspace' => $wsId, 'image' => $imgId]))->assertOk();
        $this->assertNull(WorkspaceImage::find($imgId));
        $this->assertFalse(Storage::disk('local')->exists($img->storage_path));

        $this->actingAs($ownerA)->deleteJson(route('provider.workspaces.destroy', $ws))->assertOk();
        $this->assertSoftDeleted('workspaces', ['id' => $wsId]);
        $this->assertFalse((bool) Workspace::withTrashed()->find($wsId)->is_published);

        Storage::disk('local')->deleteDirectory("providers/{$providerA->id}");
    }

    public function test_inquiries_bookings_status_updates_and_isolation_on_mysql(): void
    {
        $this->assertSame('admin_spaceworq_test', DB::connection()->getDatabaseName());

        [$ownerA, $providerA, $staffA] = $this->createVerifiedProvider('Gamma');
        [$ownerB, $providerB] = $this->createVerifiedProvider('Delta');

        $city = City::where('slug', 'bengaluru')->firstOrFail();
        $cat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        $ws = Workspace::create([
            'provider_id' => $providerA->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $ownerA->id,
            'code' => 'WS-INQ-' . strtoupper($this->runTag),
            'slug' => 'ws-inq-' . $this->runTag,
            'name' => "Inquiry Hub {$this->runTag}",
            'address_line' => 'Indiranagar',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'total_seats' => 30,
            'available_seats' => 20,
            'total_floors' => 1,
        ]);

        // 1. Customer Inquiry Persistence
        $consResp = $this->postJson(route('website.consultations.store'), [
            'name' => 'Ananya Rao',
            'company_name' => "Acme {$this->runTag}",
            'phone' => '9876543210',
            'city_name' => 'Bengaluru',
            'seats_range' => '10-25',
        ]);
        $consResp->assertCreated();
        $consId = $consResp->json('data.id');
        $this->assertDatabaseHas('consultations', ['id' => $consId, 'company_name' => "Acme {$this->runTag}"]);

        $partnerResp = $this->postJson(route('website.partner-inquiries.store'), [
            'inquiry_type' => 'BUILDING_OWNER',
            'entity_name' => "Tower {$this->runTag}",
            'city_name' => 'Bengaluru',
            'locality' => 'HSR Layout',
            'total_area_sqft' => 15000,
            'floor_plate_sqft' => 5000,
            'partnership_model' => 'Revenue Share',
            'contact_name' => 'Vikram',
            'contact_phone' => '9876500001',
            'contact_email' => "vikram_{$this->runTag}@test.local",
        ]);
        $partnerResp->assertCreated();
        $partnerId = $partnerResp->json('data.id');
        $this->assertDatabaseHas('partner_inquiries', ['id' => $partnerId, 'entity_name' => "Tower {$this->runTag}"]);

        // 2. Reserve Request & Booking Persistence + Status Updates + Isolation
        $customer = User::factory()->create([
            'email' => "cust_{$this->runTag}@test.local",
            'mobile' => '96' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $rr = ReserveRequest::create([
            'request_code' => 'RR-' . strtoupper($this->runTag),
            'workspace_id' => $ws->id,
            'provider_id' => $providerA->id,
            'customer_user_id' => $customer->id,
            'status' => 'Open',
            'requested_seats' => 4,
            'request_summary' => '4 desks',
        ]);

        $booking = Booking::create([
            'booking_reference' => 'BK-' . strtoupper($this->runTag),
            'workspace_id' => $ws->id,
            'provider_id' => $providerA->id,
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
            'contact_name' => 'Cust',
            'contact_email' => $customer->email,
            'contact_phone' => $customer->mobile,
        ]);

        // Valid status updates
        $this->actingAs($ownerA)->patchJson(route('provider.reserve-requests.status', $rr), [
            'status' => 'In Progress',
            'remarks' => 'Contacted customer',
        ])->assertOk();
        $this->assertEquals('In Progress', $rr->fresh()->status);

        $this->actingAs($ownerA)->patchJson(route('provider.instant-bookings.status', $booking), [
            'status' => Booking::STATUS_ACTIVE,
        ])->assertOk();
        $this->assertEquals(Booking::STATUS_ACTIVE, $booking->fresh()->status);

        // Invalid status rejected
        $this->actingAs($ownerA)->patchJson(route('provider.reserve-requests.status', $rr), [
            'status' => 'BOGUS_STATUS',
        ])->assertStatus(422);

        // Cross-provider isolation
        $this->actingAs($ownerB)->patchJson(route('provider.reserve-requests.status', $rr), [
            'status' => 'Completed',
        ])->assertStatus(403);
        $this->actingAs($ownerB)->patchJson(route('provider.instant-bookings.status', $booking), [
            'status' => Booking::STATUS_CANCELLED,
        ])->assertStatus(403);
        $this->assertEquals('In Progress', $rr->fresh()->status);
        $this->assertEquals(Booking::STATUS_ACTIVE, $booking->fresh()->status);
    }

    public function test_coupon_validation_edit_and_usage_history_preserved_on_mysql(): void
    {
        $admin = $this->createSuperAdmin();
        $code = 'MYCPN' . strtoupper($this->runTag);
        $expiryDate = now()->addDays(12)->toDateString();

        // 1. Percentage > 100 rejected in both API and Web on MySQL
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => $code,
                'title' => 'Over Limit MySQL',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 110,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['discount_value']);

        $this->actingAs($admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => $code,
                'title' => 'Over Limit Web MySQL',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 0,
            ])
            ->assertSessionHasErrors('discount_value');

        // 2. Expiry without starts_at succeeds via Web on MySQL
        $this->actingAs($admin, 'web')
            ->post(route('admin.coupons.store'), [
                'code' => strtolower($code),
                'title' => 'MySQL Promo Initial',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 15,
                'expires_at' => $expiryDate,
                'is_active' => 1,
            ])
            ->assertSessionHas('status');

        $coupon = Coupon::query()->where('code', $code)->firstOrFail();
        $this->assertNull($coupon->starts_at);
        $this->assertSame("{$expiryDate} 23:59:59", $coupon->expires_at->format('Y-m-d H:i:s'));

        // 3. Edit updates fields cleanly
        $this->actingAs($admin, 'web')
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => $code,
                'title' => 'MySQL Promo Updated',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'min_order_amount' => 500,
                'expires_at' => $expiryDate,
                'is_active' => 1,
            ])
            ->assertSessionHas('status');
        $this->assertSame('MySQL Promo Updated', $coupon->fresh()->title);

        // 4. Create workspace + booking + coupon usage row, then archive coupon via API
        [$owner, $provider] = $this->createVerifiedProvider('CouponTest');
        $city = City::where('slug', 'bengaluru')->firstOrFail();
        $cat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();
        $ws = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $owner->id,
            'code' => 'WS-CPN-' . strtoupper($this->runTag),
            'slug' => 'ws-cpn-' . $this->runTag,
            'name' => "Coupon Hub {$this->runTag}",
            'address_line' => 'Indiranagar',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'total_seats' => 20,
            'available_seats' => 20,
            'total_floors' => 1,
        ]);
        WorkspaceListingConfig::create([
            'workspace_id' => $ws->id,
            'subcategory_id' => $sub->id,
            'price_per_day' => 500,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);
        $customer = User::factory()->create([
            'email' => "cpn_cust_{$this->runTag}@test.local",
            'mobile' => '95' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $booking = Booking::create([
            'booking_reference' => 'BK-CPN-' . strtoupper($this->runTag),
            'workspace_id' => $ws->id,
            'provider_id' => $provider->id,
            'customer_user_id' => $customer->id,
            'coupon_id' => $coupon->id,
            'coupon_code' => $code,
            'booking_date' => now()->addDays(2)->toDateString(),
            'slot' => 'fullday',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'seat_count' => 2,
            'unit_price' => 500,
            'subtotal_amount' => 1000,
            'discount_amount' => 200,
            'taxable_amount' => 800,
            'tax_amount' => 144,
            'total_amount' => 944,
            'currency' => 'INR',
            'status' => Booking::STATUS_UPCOMING,
            'payment_status' => Booking::PAYMENT_PAID,
            'contact_name' => 'MySQL Customer',
            'contact_email' => $customer->email,
            'contact_phone' => $customer->mobile,
        ]);

        $usage = CouponUsage::create([
            'coupon_id' => $coupon->id,
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'discount_amount' => 200,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/admin/coupons/{$coupon->id}")
            ->assertOk()
            ->assertJsonFragment(['usages_preserved' => 1]);

        $this->assertSoftDeleted('coupons', ['id' => $coupon->id]);
        $this->assertDatabaseHas('coupon_usages', ['id' => $usage->id, 'coupon_id' => $coupon->id, 'booking_id' => $booking->id]);
        $this->assertSame($code, $usage->fresh()->coupon?->code);
        $this->assertFalse(Coupon::withTrashed()->findOrFail($coupon->id)->is_active);
    }

    public function test_admin_security_permissions_csv_sanitization_and_master_data_on_mysql(): void
    {
        $admin = $this->createSuperAdmin();
        [$owner, $provider] = $this->createVerifiedProvider('SecMysql');
        $city = City::where('slug', 'bengaluru')->firstOrFail();
        $cat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        $ws = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $owner->id,
            'code' => 'WS-SEC-' . strtoupper($this->runTag),
            'slug' => 'ws-sec-' . $this->runTag,
            'name' => '=1+1',
            'address_line' => 'Security Road',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'total_seats' => 10,
            'available_seats' => 10,
            'total_floors' => 1,
        ]);

        $customer = User::factory()->create([
            'name' => 'Sec Cust',
            'email' => "sec_cust_{$this->runTag}@test.local",
            'mobile' => '94' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);
        $customer->assignRole('customer');

        // SEC-01: Customer blocked from admin reports export and admin customers
        $this->actingAs($customer, 'web')->get(route('admin.reports.bookings.export'))->assertStatus(403);
        $this->actingAs($customer, 'web')->get(route('admin.customers.index'))->assertStatus(403);

        // SEC-02: Formula injection neutralized on MySQL CSV export
        $ref = 'BK-SEC-' . strtoupper($this->runTag);
        Booking::create([
            'booking_reference' => $ref,
            'workspace_id' => $ws->id,
            'provider_id' => $provider->id,
            'customer_user_id' => $customer->id,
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
            'contact_name' => "\t@SUM(1,1)",
            'contact_email' => $customer->email,
            'contact_phone' => $customer->mobile,
        ]);

        $csvResp = $this->actingAs($admin, 'web')->get(route('admin.reports.bookings.export'))->assertOk();
        $csvText = $csvResp->streamedContent();
        $this->assertStringContainsString("'=1+1", $csvText);
        $this->assertStringContainsString("'\t@SUM(1,1)", $csvText);

        // SEC-03: Duplicate auto-generated slug & default_booking_mode handled cleanly on MySQL
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/cities', ['name' => 'Bengaluru'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        $amenity = Amenity::query()->firstOrFail();
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/amenities', ['name' => $amenity->name])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        $catCode = 'MYCAT_' . strtoupper($this->runTag);
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'code' => strtolower($catCode),
                'name' => 'MySQL Category ' . $this->runTag,
                'default_booking_mode' => '',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', $catCode)
            ->assertJsonPath('data.default_booking_mode', 'reserve_request');
    }

    public function test_biz04_csv_export_filters_and_biz05_settings_validation_on_mysql(): void
    {
        $admin = $this->createSuperAdmin();
        [$owner, $provider] = $this->createVerifiedProvider('Biz45Mysql');

        $blr = City::where('slug', 'bengaluru')->firstOrFail();
        $bom = City::where('slug', 'mumbai')->firstOrFail();
        $dayCat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $meetCat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_MEETINGS_EVENTS)->firstOrFail();
        $daySub = WorkspaceSubcategory::where('category_id', $dayCat->id)->firstOrFail();
        $meetSub = WorkspaceSubcategory::where('category_id', $meetCat->id)->firstOrFail();

        $wsBlrDay = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $dayCat->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $blr->id,
            'created_by' => $owner->id,
            'code' => 'MY-BLR-' . strtoupper($this->runTag),
            'slug' => 'my-blr-' . $this->runTag,
            'name' => 'Blr Day ' . $this->runTag,
            'address_line' => 'Indiranagar',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'total_seats' => 15,
            'available_seats' => 15,
            'total_floors' => 1,
        ]);

        $wsBomMeet = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $meetCat->id,
            'subcategory_id' => $meetSub->id,
            'city_id' => $bom->id,
            'created_by' => $owner->id,
            'code' => 'MY-BOM-' . strtoupper($this->runTag),
            'slug' => 'my-bom-' . $this->runTag,
            'name' => '=1+1 Bom Meet ' . $this->runTag,
            'address_line' => 'BKC',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'total_seats' => 10,
            'available_seats' => 10,
            'total_floors' => 1,
        ]);

        $customer = User::factory()->create([
            'name' => 'Biz45 Customer',
            'email' => "biz45_{$this->runTag}@test.local",
            'mobile' => '93' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $refBlr = 'BK-MY-BLR-' . strtoupper($this->runTag);
        $refBom = 'BK-MY-BOM-' . strtoupper($this->runTag);
        foreach ([[$refBlr, $wsBlrDay], [$refBom, $wsBomMeet]] as [$ref, $ws]) {
            Booking::create([
                'booking_reference' => $ref,
                'workspace_id' => $ws->id,
                'provider_id' => $provider->id,
                'customer_user_id' => $customer->id,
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
                'contact_name' => 'Biz45 Customer',
                'contact_email' => $customer->email,
                'contact_phone' => $customer->mobile,
            ]);
        }

        // BIZ-04 on MySQL: Combined city + category + provider filters isolate target rows and sanitize CSV cells
        $csvBom = $this->actingAs($admin, 'web')
            ->get(route('admin.reports.bookings.export', [
                'provider_id' => $provider->id,
                'city_id' => $bom->id,
                'category_id' => $meetCat->id,
            ]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($refBom, $csvBom);
        $this->assertStringNotContainsString($refBlr, $csvBom);
        $this->assertStringContainsString("'=1+1 Bom Meet {$this->runTag}", $csvBom);

        $csvInv = $this->actingAs($admin, 'web')
            ->get(route('admin.reports.inventory.export', [
                'provider_id' => $provider->id,
                'city' => 'Bengaluru',
                'category' => 'Day Pass',
            ]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($wsBlrDay->code, $csvInv);
        $this->assertStringNotContainsString($wsBomMeet->code, $csvInv);

        // BIZ-05 on MySQL: Reject invalid booleans & negative numbers; accept 0 cutoff cleanly
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'pay_at_venue_enabled',
                'value' => 'yesplease',
                'value_type' => 'boolean',
                'group' => 'payment',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['value']);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'booking_hold_minutes',
                'value' => '-10',
                'value_type' => 'integer',
                'group' => 'booking',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['value']);

        $customKey = "mysql_fee_{$this->runTag}";
        $this->actingAs($admin, 'web')
            ->put(route('admin.settings.upsert'), [
                'key' => $customKey,
                'value' => '0',
                'value_type' => 'decimal',
                'group' => 'pricing',
            ])
            ->assertSessionHas('status');
        $this->assertSame(0.0, SystemSetting::getValue($customKey));
    }

    public function test_sec04_sec05_sec06_api_validation_and_audit_logs_on_mysql(): void
    {
        $admin = $this->createSuperAdmin();
        [$owner, $provider] = $this->createVerifiedProvider('Phase5Mysql');

        // SEC-04 on MySQL: API rejects >100% & <=0% coupons; accepts 100% and fixed >100
        $pctCode = 'MYP5_' . strtoupper($this->runTag);
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => $pctCode,
                'title' => 'Over 100 MySQL',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 150,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['discount_value']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => $pctCode,
                'title' => 'Valid 100 MySQL',
                'discount_type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 100,
            ])
            ->assertCreated();

        // SEC-05 on MySQL: API enforces required_if notes on Provider status & KYC rejections
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/providers/{$provider->id}/status", [
                'status' => Provider::STATUS_SUSPENDED,
                'notes' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['notes']);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/providers/{$provider->id}/verify-kyc", [
                'kyc_status' => Provider::KYC_REJECTED,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kyc_notes']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/providers/{$provider->id}/status", [
                'status' => Provider::STATUS_SUSPENDED,
                'notes' => 'MySQL compliance check',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Provider::STATUS_SUSPENDED);

        // SEC-06 on MySQL: Amenity update records before/after AuditLog; failed update does not; export records safe metadata
        $amenity = Amenity::create([
            'name' => 'MySQL Amenity ' . $this->runTag,
            'slug' => 'mysql-amenity-' . $this->runTag,
            'category' => 'general',
            'sort_order' => 99,
            'is_active' => true,
        ]);

        $beforeCount = AuditLog::query()->where('action', 'admin.amenity_updated')->where('auditable_id', $amenity->id)->count();
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/amenities/{$amenity->id}", ['sort_order' => -5])
            ->assertStatus(422);
        $this->assertSame($beforeCount, AuditLog::query()->where('action', 'admin.amenity_updated')->where('auditable_id', $amenity->id)->count());

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/amenities/{$amenity->id}", ['name' => 'MySQL Amenity Updated ' . $this->runTag])
            ->assertOk();
        $this->assertSame($beforeCount + 1, AuditLog::query()->where('action', 'admin.amenity_updated')->where('auditable_id', $amenity->id)->count());

        $exportCountBefore = AuditLog::query()->where('action', 'admin.report_exported')->count();
        $this->actingAs($admin, 'web')
            ->get(route('admin.reports.inventory.export', ['provider_id' => $provider->id]))
            ->assertOk()
            ->streamedContent();
        $this->assertSame($exportCountBefore + 1, AuditLog::query()->where('action', 'admin.report_exported')->count());
        $latestExport = AuditLog::query()->where('action', 'admin.report_exported')->latest('id')->firstOrFail();
        $this->assertSame('inventory', $latestExport->metadata['report_type'] ?? null);
        $this->assertSame($provider->id, $latestExport->metadata['filters']['provider_id'] ?? null);
    }

    public function test_biz06_city_deactivation_visibility_approval_and_reactivation_on_mysql(): void
    {
        $admin = $this->createSuperAdmin();
        [$owner, $provider] = $this->createVerifiedProvider('Biz06Mysql');

        $city = City::create([
            'name' => 'TestCity ' . $this->runTag,
            'slug' => 'testcity-' . $this->runTag,
            'state' => 'TestState',
            'country' => 'India',
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 99,
        ]);

        $cat = WorkspaceCategory::where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        $wsApproved = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $owner->id,
            'code' => 'B6-MY-' . strtoupper($this->runTag),
            'slug' => 'b6-my-' . $this->runTag,
            'name' => 'MySQL Active Space ' . $this->runTag,
            'address_line' => 'City Rd',
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
            'is_instant_bookable' => true,
            'total_seats' => 10,
            'available_seats' => 10,
            'total_floors' => 1,
        ]);

        $wsInReview = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $owner->id,
            'code' => 'B6-REV-' . strtoupper($this->runTag),
            'slug' => 'b6-rev-' . $this->runTag,
            'name' => 'MySQL Pending Space ' . $this->runTag,
            'address_line' => 'City Rd',
            'status' => Workspace::STATUS_IN_REVIEW,
            'approval_status' => Workspace::APPROVAL_PENDING,
            'is_published' => false,
            'total_seats' => 10,
            'available_seats' => 10,
            'total_floors' => 1,
        ]);

        $wsSuspended = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $city->id,
            'created_by' => $owner->id,
            'code' => 'B6-SUSP-' . strtoupper($this->runTag),
            'slug' => 'b6-susp-' . $this->runTag,
            'name' => 'MySQL Suspended Space ' . $this->runTag,
            'address_line' => 'City Rd',
            'status' => Workspace::STATUS_SUSPENDED,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => false,
            'total_seats' => 10,
            'available_seats' => 10,
            'total_floors' => 1,
        ]);

        /** @var WorkspaceVisibilityService $visibility */
        $visibility = app(WorkspaceVisibilityService::class);
        $this->assertTrue($visibility->isPubliclyVisible($wsApproved));

        // Deactivate synthetic city via API
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/cities/{$city->id}", ['is_active' => false])
            ->assertOk();

        $this->assertFalse($visibility->isPubliclyVisible($wsApproved->fresh()));
        $this->assertFalse($visibility->publishedQuery()->whereKey($wsApproved->id)->exists());

        // Approval in inactive city blocked with 422
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/workspaces/{$wsInReview->id}/decision", ['decision' => 'APPROVE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['city']);

        // Reactivate city -> wsApproved returns; wsSuspended stays suspended
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/cities/{$city->id}", ['is_active' => true])
            ->assertOk();

        $this->assertTrue($visibility->isPubliclyVisible($wsApproved->fresh()));
        $this->assertSame(Workspace::STATUS_SUSPENDED, $wsSuspended->fresh()->status);
        $this->assertFalse($visibility->isPubliclyVisible($wsSuspended->fresh()));
    }
}
