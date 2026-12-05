<?php

namespace App\Services\Admin;

use App\Models\Amenity;
use App\Models\City;
use App\Models\Locality;
use App\Models\WorkspaceCategory;
use App\Models\WorkspaceSubcategory;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function storeCity(Request $request): City
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $name = trim($validated['name']);
        $rawSlug = filled($validated['slug'] ?? null) ? (string) $validated['slug'] : $name;
        $slug = $this->resolveUniqueSlug($rawSlug, 'cities', 'City');

        return City::query()->create([
            'name' => $name,
            'slug' => $slug,
            'state' => filled($validated['state'] ?? null) ? trim((string) $validated['state']) : null,
            'country' => filled($validated['country'] ?? null) ? trim((string) $validated['country']) : 'India',
            'is_featured' => $request->boolean('is_featured', false),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);
    }

    public function updateCity(City $city, Request $request): City
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'slug' => ['sometimes', 'required', 'string', 'max:120'],
            'state' => ['sometimes', 'nullable', 'string', 'max:120'],
            'country' => ['sometimes', 'required', 'string', 'max:100'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('slug', $validated)) {
            $validated['slug'] = $this->resolveUniqueSlug((string) $validated['slug'], 'cities', 'City', $city->id);
        }
        if (array_key_exists('country', $validated)) {
            $validated['country'] = trim((string) $validated['country']);
        }
        if ($request->has('is_featured')) {
            $validated['is_featured'] = $request->boolean('is_featured');
        }
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $city->forceFill($validated)->save();

        return $city;
    }

    public function storeLocality(Request $request): Locality
    {
        $validated = $request->validate([
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $cityId = (int) $validated['city_id'];
        $name = trim($validated['name']);
        $rawSlug = filled($validated['slug'] ?? null) ? (string) $validated['slug'] : $name;
        $slug = $this->resolveUniqueSlug($rawSlug, 'localities', 'Locality', null, $cityId);

        return Locality::query()->create([
            'city_id' => $cityId,
            'name' => $name,
            'slug' => $slug,
            'pincode' => filled($validated['pincode'] ?? null) ? trim((string) $validated['pincode']) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);
    }

    public function updateLocality(Locality $locality, Request $request): Locality
    {
        $validated = $request->validate([
            'city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'required', 'string', 'max:150'],
            'pincode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $targetCityId = (int) ($validated['city_id'] ?? $locality->city_id);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('slug', $validated)) {
            $validated['slug'] = $this->resolveUniqueSlug((string) $validated['slug'], 'localities', 'Locality', $locality->id, $targetCityId);
        } elseif ($targetCityId !== (int) $locality->city_id) {
            $this->resolveUniqueSlug((string) $locality->slug, 'localities', 'Locality', $locality->id, $targetCityId);
        }
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $locality->forceFill($validated)->save();

        return $locality;
    }

    public function storeCategory(Request $request): WorkspaceCategory
    {
        $input = $request->all();
        if (isset($input['code']) && is_string($input['code'])) {
            $input['code'] = strtoupper(trim($input['code']));
        }

        $validated = Validator::make($input, [
            'code' => ['required', 'string', 'max:50', 'unique:workspace_categories,code'],
            'name' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'badge_label' => ['nullable', 'string', 'max:60'],
            'default_booking_mode' => ['nullable', 'string', 'in:instant_book,reserve_request'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        return WorkspaceCategory::query()->create([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'subtitle' => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'badge_label' => $validated['badge_label'] ?? null,
            'default_booking_mode' => ! empty($validated['default_booking_mode'])
                ? $validated['default_booking_mode']
                : 'reserve_request',
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);
    }

    public function storeSubcategory(Request $request): WorkspaceSubcategory
    {
        $input = $request->all();
        if (isset($input['code']) && is_string($input['code'])) {
            $input['code'] = strtoupper(trim($input['code']));
        }

        $validated = Validator::make($input, [
            'category_id' => ['required', 'integer', 'exists:workspace_categories,id'],
            'code' => ['required', 'string', 'max:60', 'unique:workspace_subcategories,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_unit_label' => ['nullable', 'string', 'max:120'],
            'supports_upcoming' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        return WorkspaceSubcategory::query()->create([
            'category_id' => (int) $validated['category_id'],
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price_unit_label' => $validated['price_unit_label'] ?? null,
            'supports_upcoming' => $request->boolean('supports_upcoming', false),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);
    }

    public function storeAmenity(Request $request): Amenity
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'icon_key' => ['nullable', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $name = trim($validated['name']);
        $rawSlug = filled($validated['slug'] ?? null) ? (string) $validated['slug'] : $name;
        $slug = $this->resolveUniqueSlug($rawSlug, 'amenities', 'Amenity');

        return Amenity::query()->create([
            'name' => $name,
            'slug' => $slug,
            'icon_key' => filled($validated['icon_key'] ?? null) ? trim((string) $validated['icon_key']) : null,
            'category' => filled($validated['category'] ?? null) ? trim((string) $validated['category']) : 'general',
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);
    }

    public function updateAmenity(Amenity $amenity, Request $request): Amenity
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'slug' => ['sometimes', 'required', 'string', 'max:120'],
            'icon_key' => ['sometimes', 'nullable', 'string', 'max:60'],
            'category' => ['sometimes', 'nullable', 'string', 'max:60'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('slug', $validated)) {
            $validated['slug'] = $this->resolveUniqueSlug((string) $validated['slug'], 'amenities', 'Amenity', $amenity->id);
        }
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        return DB::transaction(function () use ($amenity, $validated, $request): Amenity {
            $auditedFields = array_keys($validated);
            $before = [];
            $after = [];

            foreach ($auditedFields as $field) {
                $before[$field] = $amenity->getAttribute($field);
            }

            $amenity->forceFill($validated)->save();

            foreach ($auditedFields as $field) {
                $after[$field] = $amenity->getAttribute($field);
            }

            $this->auditLogService->log('admin.amenity_updated', $request->user(), $amenity, [
                'amenity_id' => $amenity->id,
                'before' => $before,
                'after' => $after,
            ], null, $request);

            return $amenity;
        });
    }

    private function resolveUniqueSlug(
        string $raw,
        string $table,
        string $entityLabel,
        ?int $ignoreId = null,
        ?int $cityId = null
    ): string {
        $slug = Str::slug(trim($raw));
        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => ["{$entityLabel} slug must contain alphanumeric characters."],
            ]);
        }

        $exists = DB::table($table)
            ->where('slug', $slug)
            ->when($cityId !== null, fn ($q) => $q->where('city_id', $cityId))
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            $scopeMsg = $cityId !== null ? ' for the selected city' : '';
            throw ValidationException::withMessages([
                'slug' => ["{$entityLabel} slug [{$slug}] already exists{$scopeMsg}."],
            ]);
        }

        return $slug;
    }
}
