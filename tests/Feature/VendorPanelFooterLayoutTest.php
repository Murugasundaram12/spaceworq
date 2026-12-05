<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Provider;
use App\Models\ProviderRole;
use App\Models\ProviderUser;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorPanelFooterLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $vendorOwner;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $city = City::where('slug', 'bengaluru')->firstOrFail();

        $this->vendorOwner = User::factory()->create([
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $provider = Provider::create([
            'owner_user_id' => $this->vendorOwner->id,
            'company_name' => 'Footer Layout QA Pvt Ltd',
            'slug' => 'footer-layout-qa-' . $this->vendorOwner->id,
            'brand_name' => 'FooterQA',
            'business_email' => 'footer-qa@vendor.test',
            'business_phone' => '9800009911',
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

        ProviderUser::create([
            'provider_id' => $provider->id,
            'user_id' => $this->vendorOwner->id,
            'provider_role_id' => $role->id,
            'role_name' => 'Provider Admin',
            'is_owner' => true,
            'status' => ProviderUser::STATUS_ACTIVE,
        ]);

        $this->superAdmin = User::factory()->create([
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_all_vendor_panel_pages_render_single_footer_inside_admin_main_with_balanced_dom(): void
    {
        $routes = [
            '/provider/dashboard',
            '/provider/workspaces',
            '/provider/users',
            '/provider/roles',
            '/provider/reserve-requests',
            '/provider/instant-bookings',
            '/provider/reports/reserve-requests',
            '/provider/reports/instant-bookings',
            '/provider/templates',
            '/provider/template-mapping',
            '/provider/profile',
            '/provider/status',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($this->vendorOwner, 'web')->get($uri);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertNotFalse($html, "Empty response body for {$uri}");
            $this->assertStringContainsString('portal-vendor', $html, "Missing portal-vendor shell class on {$uri}");
            $this->assertStringNotContainsString('Copyright @ Provider.com', $html, "Legacy duplicate footer remains on {$uri}");

            $dom = new DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);

            $footers = $xpath->query("//footer[contains(concat(' ', normalize-space(@class), ' '), ' admin-footer ')]");
            $this->assertSame(1, $footers->length, "Expected exactly 1 .admin-footer element on {$uri}, found {$footers->length}");

            $footerNode = $footers->item(0);
            $parentNode = $footerNode?->parentNode;
            $parentClass = $parentNode instanceof \DOMElement ? $parentNode->getAttribute('class') : '';

            $this->assertStringContainsString(
                'admin-main',
                $parentClass,
                "Expected .admin-footer parent to be .admin-main on {$uri}, got parent class [{$parentClass}]"
            );

            $dashboardFooters = $xpath->query("//main[contains(concat(' ', normalize-space(@class), ' '), ' dashboard-content ')]//footer");
            $this->assertSame(0, $dashboardFooters->length, "Unexpected footer nested inside .dashboard-content on {$uri}");

            $shellFooters = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' admin-shell ')]/footer");
            $this->assertSame(0, $shellFooters->length, "Footer leaked out of .admin-main directly into .admin-shell on {$uri}");

            $bodyFooters = $xpath->query('//body/footer');
            $this->assertSame(0, $bodyFooters->length, "Footer leaked out of .admin-shell directly into <body> on {$uri}");
        }
    }

    public function test_vendor_views_have_zero_unmatched_div_tags_and_super_admin_footer_remains_intact(): void
    {
        $vendorViews = glob(resource_path('views/vendor/{,*/}*.blade.php'), GLOB_BRACE) ?: [];
        $this->assertNotEmpty($vendorViews);

        foreach ($vendorViews as $viewPath) {
            $contents = file_get_contents($viewPath) ?: '';
            $openDivs = preg_match_all('/<div\b/i', $contents);
            $closeDivs = preg_match_all('/<\/div\s*>/i', $contents);

            $this->assertSame(
                $openDivs,
                $closeDivs,
                basename($viewPath) . " has mismatched div balance (+{$openDivs}/-{$closeDivs})."
            );
            $this->assertSame(
                0,
                preg_match_all('/<footer\b/i', $contents),
                basename($viewPath) . ' must not hardcode a duplicate <footer> tag; it extends layouts.adminpanel.'
            );
        }

        $adminResponse = $this->actingAs($this->superAdmin, 'web')->get('/admin/dashboard');
        $adminResponse->assertOk();
        $adminHtml = $adminResponse->getContent();
        $this->assertStringContainsString('portal-admin', $adminHtml);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $adminHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $adminFooters = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' admin-main ')]/footer[contains(concat(' ', normalize-space(@class), ' '), ' admin-footer ')]");
        $this->assertSame(1, $adminFooters->length);
    }
}
