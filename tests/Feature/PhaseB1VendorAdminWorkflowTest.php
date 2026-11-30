<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\City;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceApprovalHistory;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceFloor;
use App\Models\WorkspaceImage;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseB1VendorAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $providerOwnerA;
    private Provider $providerA;
    private User $providerOwnerB;
    private Provider $providerB;
    private City $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->city = City::where('slug', 'bengaluru')->firstOrFail();

        // 1. Super Admin Account
        $this->admin = User::factory()->create([
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        // 2. Provider A (Active & KYC Verified)
        $this->providerOwnerA = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->providerOwnerA->assignRole('provider_owner');

        $this->providerA = Provider::create([
            'owner_user_id' => $this->providerOwnerA->id,
            'company_name' => 'Nexus Coworking Pvt Ltd',
            'slug' => 'nexus-coworking',
            'brand_name' => 'NexusHub',
            'business_email' => 'contact@nexushub.test',
            'business_phone' => '9845012345',
            'city_id' => $this->city->id,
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

        ProviderUser::create([
            'provider_id' => $this->providerA->id,
            'user_id' => $this->providerOwnerA->id,
            'provider_role_id' => $roleA->id,
            'role_name' => 'Provider Owner',
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);

        // 3. Provider B (Active & KYC Verified)
        $this->providerOwnerB = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->providerOwnerB->assignRole('provider_owner');

        $this->providerB = Provider::create([
            'owner_user_id' => $this->providerOwnerB->id,
            'company_name' => 'Zenith Spaces LLP',
            'slug' => 'zenith-spaces',
            'brand_name' => 'Zenith',
            'business_email' => 'info@zenith.test',
            'business_phone' => '9845098765',
            'city_id' => $this->city->id,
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
            'user_id' => $this->providerOwnerB->id,
            'provider_role_id' => $roleB->id,
            'role_name' => 'Provider Owner',
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);
    }

    private function createWorkspace(Provider $provider, User $creator, string $status = Workspace::STATUS_DRAFT, string $approvalStatus = Workspace::APPROVAL_PENDING): Workspace
    {
        $cat = WorkspaceCategory::where('code', 'LONG_TERM_LEASING')->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        $ws = Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $this->city->id,
            'created_by' => $creator->id,
            'code' => 'WS-' . strtoupper(substr(md5(uniqid()), 0, 6)),
            'slug' => 'workspace-' . strtolower(substr(md5(uniqid()), 0, 6)),
            'name' => 'Nexus Prime Hub ' . rand(100, 999),
            'address_line' => '12th Main Indiranagar',
            'status' => $status,
            'approval_status' => $approvalStatus,
            'is_published' => ($status === Workspace::STATUS_ACTIVE && $approvalStatus === Workspace::APPROVAL_APPROVED),
            'total_seats' => 40,
            'available_seats' => 30,
            'total_floors' => 2,
        ]);

        // Add dummy floors and image
        WorkspaceFloor::create([
            'workspace_id' => $ws->id,
            'floor_number' => 1,
            'label' => 'Ground Floor',
            'total_seats' => 20,
        ]);

        WorkspaceImage::create([
            'workspace_id' => $ws->id,
            'disk' => 'local',
            'storage_path' => 'workspaces/test1.jpg',
            'original_filename' => 'test1.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 102400,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        return $ws;
    }

    public function test_complete_vendor_to_super_admin_approval_and_rejection_lifecycle(): void
    {
        // Step 1: Vendor creates DRAFT workspace
        $workspace = $this->createWorkspace($this->providerA, $this->providerOwnerA);
        $this->assertEquals(Workspace::STATUS_DRAFT, $workspace->status);

        // Step 2: Vendor submits workspace for review (DRAFT -> In Review)
        $submitResp = $this->actingAs($this->providerOwnerA)
            ->postJson(route('provider.workspaces.submit-review', $workspace));
        $submitResp->assertOk();
        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $workspace->status);
        $this->assertEquals(Workspace::APPROVAL_PENDING, $workspace->approval_status);
        $this->assertFalse((bool) $workspace->is_published);

        // Step 3: Super Admin lists pending workspaces
        $adminListResp = $this->actingAs($this->admin)
            ->get(route('admin.workspaces.index', ['status' => Workspace::STATUS_IN_REVIEW]));
        $adminListResp->assertOk();
        $adminListResp->assertSee($workspace->name);
        $adminListResp->assertSee(route('admin.workspaces.show', $workspace), false);

        // Step 4: Super Admin inspects workspace details, images and floors
        $adminShowResp = $this->actingAs($this->admin)
            ->get(route('admin.workspaces.show', $workspace));
        $adminShowResp->assertOk();
        $adminShowResp->assertSee($workspace->name);
        $adminShowResp->assertSee('Ground Floor');
        $adminShowResp->assertSee('Nexus Coworking Pvt Ltd');

        // Step 5: Super Admin rejects workspace with reasons (In Review -> REJECTED)
        $rejectionNotes = 'Need high-resolution images of conference room and valid floor plan.';
        $rejectResp = $this->actingAs($this->admin)
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'REJECT',
                'notes' => $rejectionNotes,
            ]);
        $rejectResp->assertRedirect();

        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_REJECTED, $workspace->status);
        $this->assertEquals(Workspace::APPROVAL_REJECTED, $workspace->approval_status);
        $this->assertFalse((bool) $workspace->is_published);

        // Verify history has rejection note
        $this->assertDatabaseHas('workspace_approval_histories', [
            'workspace_id' => $workspace->id,
            'from_status' => Workspace::STATUS_IN_REVIEW,
            'to_status' => Workspace::STATUS_REJECTED,
            'notes' => $rejectionNotes,
        ]);

        // Step 6: Vendor resubmits the rejected workspace (REJECTED -> In Review)
        $resubmitResp = $this->actingAs($this->providerOwnerA)
            ->postJson(route('provider.workspaces.submit-review', $workspace));
        $resubmitResp->assertOk();
        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $workspace->status);
        $this->assertEquals(Workspace::APPROVAL_PENDING, $workspace->approval_status);

        // Step 7: Super Admin approves the workspace (In Review -> ACTIVE / APPROVED)
        $approveResp = $this->actingAs($this->admin)
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'APPROVE',
            ]);
        $approveResp->assertRedirect();

        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_ACTIVE, $workspace->status);
        $this->assertEquals(Workspace::APPROVAL_APPROVED, $workspace->approval_status);
        $this->assertTrue((bool) $workspace->is_published);
        $this->assertEquals($this->admin->id, $workspace->approved_by);
        $this->assertNotNull($workspace->approved_at);

        // Verify approval audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.workspace_approve',
            'actor_user_id' => $this->admin->id,
            'auditable_id' => $workspace->id,
        ]);
    }

    public function test_super_admin_cannot_approve_workspace_if_provider_not_active_or_kyc_unverified(): void
    {
        // Create an unverified provider
        $unverifiedProvider = Provider::create([
            'owner_user_id' => $this->providerOwnerA->id,
            'company_name' => 'Unverified Provider Hub',
            'slug' => 'unverified-hub',
            'business_email' => 'unverified@hub.test',
            'business_phone' => '9845000000',
            'city_id' => $this->city->id,
            'status' => Provider::STATUS_PENDING,
            'kyc_status' => Provider::KYC_PENDING,
        ]);

        $workspace = $this->createWorkspace($unverifiedProvider, $this->providerOwnerA, Workspace::STATUS_IN_REVIEW);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.workspaces.show', $workspace))
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'APPROVE',
            ]);

        $response->assertRedirect(route('admin.workspaces.show', $workspace));
        $response->assertSessionHasErrors('provider');

        // Workspace must remain In Review and unpublished
        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $workspace->status);
        $this->assertFalse((bool) $workspace->is_published);
    }

    public function test_non_admin_cannot_access_admin_workspace_routes_or_decisions(): void
    {
        $workspace = $this->createWorkspace($this->providerA, $this->providerOwnerA, Workspace::STATUS_IN_REVIEW);

        // Provider user attempts to view admin workspace detail
        $this->actingAs($this->providerOwnerA)
            ->get(route('admin.workspaces.show', $workspace))
            ->assertStatus(403);

        // Provider user attempts to approve workspace
        $this->actingAs($this->providerOwnerA)
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'APPROVE',
            ])
            ->assertStatus(403);
    }

    public function test_cross_provider_cannot_submit_workspace_belonging_to_another_provider(): void
    {
        // Workspace belongs to Provider A
        $workspaceA = $this->createWorkspace($this->providerA, $this->providerOwnerA, Workspace::STATUS_DRAFT);

        // Provider Owner B attempts to submit Provider A's workspace
        $this->actingAs($this->providerOwnerB)
            ->postJson(route('provider.workspaces.submit-review', $workspaceA))
            ->assertStatus(403);

        // Workspace status must not change
        $this->assertEquals(Workspace::STATUS_DRAFT, $workspaceA->fresh()->status);
    }

    public function test_repeated_identical_decisions_are_idempotent_and_do_not_duplicate_history(): void
    {
        $workspace = $this->createWorkspace($this->providerA, $this->providerOwnerA, Workspace::STATUS_IN_REVIEW);

        // First Approval
        $this->actingAs($this->admin)
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'APPROVE',
            ])->assertRedirect();

        $historyCountAfterFirst = WorkspaceApprovalHistory::where('workspace_id', $workspace->id)->count();

        // Second redundant Approval
        $this->actingAs($this->admin)
            ->post(route('admin.workspaces.decision', $workspace), [
                'decision' => 'APPROVE',
            ])->assertRedirect();

        $historyCountAfterSecond = WorkspaceApprovalHistory::where('workspace_id', $workspace->id)->count();

        // Must not create duplicate history
        $this->assertEquals($historyCountAfterFirst, $historyCountAfterSecond);
    }
}
