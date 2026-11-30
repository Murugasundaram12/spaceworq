<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceApprovalHistory;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceSubcategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseAIntegrationFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerA;
    private Provider $providerA;
    private User $ownerB;
    private Provider $providerB;
    private City $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->city = City::where('slug', 'bengaluru')->firstOrFail();

        // Provider A
        $this->ownerA = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->ownerA->assignRole('provider_owner');

        $this->providerA = Provider::create([
            'owner_user_id' => $this->ownerA->id,
            'company_name' => 'Alpha Workspaces Pvt Ltd',
            'slug' => 'alpha-workspaces',
            'brand_name' => 'AlphaWorq',
            'business_email' => 'ops@alphaworq.test',
            'business_phone' => '9800000201',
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
            'user_id' => $this->ownerA->id,
            'provider_role_id' => $roleA->id,
            'role_name' => 'Provider Owner',
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);

        // Provider B
        $this->ownerB = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->ownerB->assignRole('provider_owner');

        $this->providerB = Provider::create([
            'owner_user_id' => $this->ownerB->id,
            'company_name' => 'Beta Workspaces Pvt Ltd',
            'slug' => 'beta-workspaces',
            'brand_name' => 'BetaWorq',
            'business_email' => 'ops@betaworq.test',
            'business_phone' => '9800000202',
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
            'user_id' => $this->ownerB->id,
            'provider_role_id' => $roleB->id,
            'role_name' => 'Provider Owner',
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);
    }

    private function createDraftWorkspace(Provider $provider, User $creator, string $catCode = 'LONG_TERM_LEASING'): Workspace
    {
        $cat = WorkspaceCategory::where('code', $catCode)->firstOrFail();
        $sub = WorkspaceSubcategory::where('category_id', $cat->id)->firstOrFail();

        return Workspace::create([
            'provider_id' => $provider->id,
            'category_id' => $cat->id,
            'subcategory_id' => $sub->id,
            'city_id' => $this->city->id,
            'created_by' => $creator->id,
            'code' => 'WS-' . strtoupper(substr(md5(uniqid()), 0, 6)),
            'slug' => 'workspace-' . strtolower(substr(md5(uniqid()), 0, 6)),
            'name' => 'Test Workspace ' . rand(100, 999),
            'address_line' => '100 MG Road',
            'status' => Workspace::STATUS_DRAFT,
            'approval_status' => Workspace::APPROVAL_PENDING,
            'is_published' => false,
            'total_seats' => 25,
            'available_seats' => 25,
            'total_floors' => 2,
        ]);
    }

    public function test_vendor_can_submit_eligible_draft_workspace_for_review(): void
    {
        $workspace = $this->createDraftWorkspace($this->providerA, $this->ownerA);
        $this->assertEquals(Workspace::STATUS_DRAFT, $workspace->status);
        $this->assertFalse((bool) $workspace->is_published);

        $response = $this->actingAs($this->ownerA)
            ->postJson(route('provider.workspaces.submit-review', ['workspace' => $workspace->id]));

        $response->assertOk();
        $response->assertJsonFragment([
            'message' => 'Workspace submitted for Super Admin review.',
        ]);

        $workspace->refresh();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $workspace->status);
        $this->assertEquals(Workspace::APPROVAL_PENDING, $workspace->approval_status);
        $this->assertFalse((bool) $workspace->is_published);

        // Verify approval history was created
        $this->assertDatabaseHas('workspace_approval_histories', [
            'workspace_id' => $workspace->id,
            'actor_user_id' => $this->ownerA->id,
            'from_status' => Workspace::STATUS_DRAFT,
            'to_status' => Workspace::STATUS_IN_REVIEW,
        ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'workspace.submitted_for_review',
            'actor_user_id' => $this->ownerA->id,
            'provider_id' => $this->providerA->id,
        ]);
    }

    public function test_submitting_already_in_review_workspace_is_idempotent(): void
    {
        $workspace = $this->createDraftWorkspace($this->providerA, $this->ownerA);
        $workspace->forceFill(['status' => Workspace::STATUS_IN_REVIEW])->save();

        $response = $this->actingAs($this->ownerA)
            ->postJson(route('provider.workspaces.submit-review', ['workspace' => $workspace->id]));

        $response->assertOk();
        $this->assertEquals(Workspace::STATUS_IN_REVIEW, $workspace->fresh()->status);
    }

    public function test_cross_provider_cannot_submit_workspace_they_do_not_own(): void
    {
        // Workspace belongs to Provider A
        $workspaceA = $this->createDraftWorkspace($this->providerA, $this->ownerA);

        // Owner B attempts to submit Workspace A for review
        $response = $this->actingAs($this->ownerB)
            ->postJson(route('provider.workspaces.submit-review', ['workspace' => $workspaceA->id]));

        $response->assertStatus(403);

        // Status must remain unchanged
        $this->assertEquals(Workspace::STATUS_DRAFT, $workspaceA->fresh()->status);
    }

    public function test_vendor_workspaces_view_contains_submit_review_elements(): void
    {
        $workspace = $this->createDraftWorkspace($this->providerA, $this->ownerA);

        $response = $this->actingAs($this->ownerA)
            ->get(route('provider.workspaces.index'));

        $response->assertOk();
        $response->assertSee('submitReviewTemplate');
        $response->assertSee('id="wsSubmitReviewBtn"', false);
    }

    public function test_customer_website_serializes_canonical_category_codes(): void
    {
        // Create an approved and published workspace for each category
        $categories = ['LONG_TERM_LEASING', 'DAY_PASS', 'MEETINGS_EVENTS', 'VIRTUAL_OFFICE'];
        $createdWorkspaces = [];

        foreach ($categories as $catCode) {
            $ws = $this->createDraftWorkspace($this->providerA, $this->ownerA, $catCode);
            $ws->forceFill([
                'status' => Workspace::STATUS_ACTIVE,
                'approval_status' => Workspace::APPROVAL_APPROVED,
                'is_published' => true,
            ])->save();
            $createdWorkspaces[] = $ws;
        }

        $response = $this->get(route('home'));
        $response->assertOk();

        $content = $response->getContent();

        // Verify each canonical category code is serialized in the JSON server payload
        foreach ($categories as $catCode) {
            $this->assertStringContainsString('"category":"' . $catCode . '"', $content);
        }

        // Verify the old broken lowercase short codes are NOT used for "category"
        $this->assertStringNotContainsString('"category":"longterm"', $content);
        $this->assertStringNotContainsString('"category":"daypass"', $content);
        $this->assertStringNotContainsString('"category":"meetings"', $content);
        $this->assertStringNotContainsString('"category":"virtual"', $content);
    }

    public function test_customer_website_with_zero_published_workspaces_outputs_empty_array(): void
    {
        // Ensure no published workspaces exist (only draft/pending)
        Workspace::query()->update(['is_published' => false, 'status' => Workspace::STATUS_DRAFT]);

        $response = $this->get(route('home'));
        $response->assertOk();

        $content = $response->getContent();
        // Server data workspaces array must be an empty array []
        $this->assertStringContainsString('workspaces: []', $content);
    }
}
