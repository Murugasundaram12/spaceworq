<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Provider;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceListingConfig;
use App\Models\WorkspaceSubcategory;
use App\Services\Booking\BookingService;
use App\Services\Booking\QuoteCalculationService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsValidationBiz05Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Workspace $dayPassWorkspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, MasterDataSeeder::class]);

        $city = City::query()->firstOrFail();

        $this->admin = User::query()->create([
            'first_name' => 'Settings',
            'last_name' => 'Admin',
            'name' => 'Settings Admin',
            'email' => 'biz05_admin_' . uniqid() . '@spaceworq.test',
            'mobile' => '99' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_SUPER_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('AdminPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('super_admin');

        $this->customer = User::query()->create([
            'first_name' => 'Policy',
            'last_name' => 'Customer',
            'name' => 'Policy Customer',
            'email' => 'biz05_cust_' . uniqid() . '@spaceworq.test',
            'mobile' => '98' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('CustPass@123'),
            'email_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $owner = User::query()->create([
            'first_name' => 'Policy',
            'last_name' => 'Owner',
            'name' => 'Policy Owner',
            'email' => 'biz05_owner_' . uniqid() . '@spaceworq.test',
            'mobile' => '97' . random_int(10000000, 99999999),
            'user_type' => User::TYPE_PROVIDER,
            'status' => User::STATUS_ACTIVE,
            'password' => Hash::make('OwnerPass@123'),
            'email_verified_at' => now(),
        ]);

        $provider = Provider::query()->create([
            'owner_user_id' => $owner->id,
            'company_name' => 'Settings Policy Spaces',
            'slug' => 'settings-policy-' . uniqid(),
            'business_email' => $owner->email,
            'business_phone' => $owner->mobile,
            'city_id' => $city->id,
            'status' => Provider::STATUS_ACTIVE,
            'kyc_status' => Provider::KYC_VERIFIED,
        ]);

        $dayCat = WorkspaceCategory::query()->where('code', WorkspaceCategory::CODE_DAY_PASS)->firstOrFail();
        $daySub = WorkspaceSubcategory::query()->where('category_id', $dayCat->id)->firstOrFail();

        $this->dayPassWorkspace = Workspace::query()->create([
            'provider_id' => $provider->id,
            'created_by' => $owner->id,
            'code' => 'SET-DAY-01',
            'slug' => 'set-day-01-' . uniqid(),
            'name' => 'Policy Verification Hub',
            'category_id' => $dayCat->id,
            'subcategory_id' => $daySub->id,
            'city_id' => $city->id,
            'address_line' => '10 Policy Ave',
            'total_floors' => 1,
            'total_seats' => 15,
            'available_seats' => 15,
            'is_instant_bookable' => true,
            'status' => Workspace::STATUS_ACTIVE,
            'approval_status' => Workspace::APPROVAL_APPROVED,
            'is_published' => true,
        ]);
        WorkspaceListingConfig::query()->create([
            'workspace_id' => $this->dayPassWorkspace->id,
            'subcategory_id' => $daySub->id,
            'price_per_day' => 1000,
            'booking_mode' => 'instant_booking',
            'is_active' => true,
        ]);
    }

    public function test_boolean_settings_accept_explicit_representations_and_reject_invalid_strings(): void
    {
        // Valid explicit boolean values accepted across Web and API
        foreach ([
            ['true', true],
            ['false', false],
            ['1', true],
            ['0', false],
            ['yes', true],
            ['no', false],
            ['on', true],
            ['off', false],
        ] as [$raw, $expected]) {
            $this->actingAs($this->admin, 'sanctum')
                ->putJson('/api/v1/admin/settings', [
                    'key' => 'pay_at_venue_enabled',
                    'value' => $raw,
                    'value_type' => 'boolean',
                    'group' => 'payment',
                ])
                ->assertOk();

            $this->assertSame($expected, SystemSetting::getValue('pay_at_venue_enabled'));
        }

        // Preserve known good true state before submitting invalid boolean strings
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.settings.upsert'), [
                'key' => 'pay_at_venue_enabled',
                'value' => 'true',
                'value_type' => 'boolean',
                'group' => 'payment',
            ])
            ->assertSessionHas('status');

        foreach (['yesplease', 'random', 'maybe', '2', '-1'] as $invalidBool) {
            $this->actingAs($this->admin, 'sanctum')
                ->putJson('/api/v1/admin/settings', [
                    'key' => 'pay_at_venue_enabled',
                    'value' => $invalidBool,
                    'value_type' => 'boolean',
                    'group' => 'payment',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['value']);

            $this->actingAs($this->admin, 'web')
                ->put(route('admin.settings.upsert'), [
                    'key' => 'pay_at_venue_enabled',
                    'value' => $invalidBool,
                    'value_type' => 'boolean',
                    'group' => 'payment',
                ])
                ->assertSessionHasErrors('value');

            // Invalid input must NEVER silently convert to false or overwrite valid stored value
            $this->assertTrue(SystemSetting::getValue('pay_at_venue_enabled'));
        }
    }

    public function test_negative_pricing_hold_and_invalid_numeric_settings_rejected_while_zero_allowed_where_valid(): void
    {
        // Reject negative and invalid hold/pricing/tax/cutoff values on Web & API
        foreach ([
            ['booking_hold_minutes', '-15', 'integer', 'booking'],
            ['booking_hold_minutes', '0', 'integer', 'booking'],
            ['booking_hold_minutes', '15.5', 'integer', 'booking'],
            ['max_instant_booking_seats', '-3', 'integer', 'booking'],
            ['max_instant_booking_seats', '0', 'integer', 'booking'],
            ['default_tax_rate', '-1', 'decimal', 'tax'],
            ['default_tax_rate', '105', 'decimal', 'tax'],
            ['half_day_multiplier', '-0.5', 'decimal', 'booking'],
            ['half_day_multiplier', '0', 'decimal', 'booking'],
            ['cancellation_cutoff_hours', '-4', 'integer', 'cancellation'],
            ['platform_service_fee', '-50', 'decimal', 'pricing'],
        ] as [$key, $badVal, $type, $group]) {
            $this->actingAs($this->admin, 'sanctum')
                ->putJson('/api/v1/admin/settings', [
                    'key' => $key,
                    'value' => $badVal,
                    'value_type' => $type,
                    'group' => $group,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['value']);

            $this->actingAs($this->admin, 'web')
                ->put(route('admin.settings.upsert'), [
                    'key' => $key,
                    'value' => $badVal,
                    'value_type' => $type,
                    'group' => $group,
                ])
                ->assertSessionHasErrors('value');
        }

        // Preserve legitimate 0 values where permitted (tax rate 0%, cancellation cutoff 0h, fee 0)
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'default_tax_rate',
                'value' => '0',
                'value_type' => 'decimal',
                'group' => 'tax',
            ])
            ->assertOk();
        $this->assertSame(0.0, SystemSetting::getValue('default_tax_rate'));

        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'cancellation_cutoff_hours',
                'value' => '0',
                'value_type' => 'integer',
                'group' => 'cancellation',
            ])
            ->assertOk();
        $this->assertSame(0, SystemSetting::getValue('cancellation_cutoff_hours'));

        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'platform_service_fee',
                'value' => '0',
                'value_type' => 'decimal',
                'group' => 'pricing',
            ])
            ->assertOk();
        $this->assertSame(0.0, SystemSetting::getValue('platform_service_fee'));
    }

    public function test_atomic_batch_rejects_partial_updates_and_valid_settings_preserve_booking_pricing(): void
    {
        // Save known valid baseline setting
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'key' => 'booking_hold_minutes',
                'value' => '15',
                'value_type' => 'integer',
                'group' => 'booking',
            ])
            ->assertOk();

        // Batch containing one valid change + one invalid change must rollback completely (zero partial update)
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'settings' => [
                    [
                        'key' => 'booking_hold_minutes',
                        'value' => '45',
                        'value_type' => 'integer',
                        'group' => 'booking',
                    ],
                    [
                        'key' => 'half_day_multiplier',
                        'value' => '-0.25',
                        'value_type' => 'decimal',
                        'group' => 'booking',
                    ],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['settings.1.value']);

        $this->assertSame(15, SystemSetting::getValue('booking_hold_minutes'));
        $this->assertNull(SystemSetting::getValue('half_day_multiplier'));

        // Valid configuration persists and works identically in QuoteCalculationService & BookingService
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings', [
                'settings' => [
                    [
                        'key' => 'half_day_multiplier',
                        'value' => '0.6',
                        'value_type' => 'decimal',
                        'group' => 'booking',
                    ],
                    [
                        'key' => 'default_tax_rate',
                        'value' => '18',
                        'value_type' => 'decimal',
                        'group' => 'tax',
                    ],
                ],
            ])
            ->assertOk();

        /** @var QuoteCalculationService $quoteService */
        $quoteService = app(QuoteCalculationService::class);
        $quote = $quoteService->calculate($this->dayPassWorkspace, 2, 'morning', null, null, null, $this->customer);

        // 1000 * 0.6 = 600/seat * 2 seats = 1200 subtotal + 18% GST (216) = 1416
        $this->assertSame(600.0, (float) $quote['unit_price']);
        $this->assertSame(1200.0, (float) $quote['subtotal_amount']);
        $this->assertSame(216.0, (float) $quote['tax_amount']);
        $this->assertSame(1416.0, (float) $quote['total_amount']);

        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booked = $bookingService->createInstantBooking($this->dayPassWorkspace, $this->customer, [
            'booking_date' => now()->addDays(2)->toDateString(),
            'seat_count' => 1,
            'slot' => 'fullday',
        ]);
        /** @var Booking $booking */
        $booking = $booked['booking'];
        $this->assertNotNull($booking->hold_expires_at);
    }
}
