<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\City;
use App\Models\Locality;
use App\Models\WorkspaceCategory;
use App\Services\Admin\MasterDataService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMasterDataController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly MasterDataService $masterDataService
    ) {}

    public function cities(): JsonResponse
    {
        return response()->json(['data' => City::query()->orderBy('sort_order')->get()]);
    }

    public function storeCity(Request $request): JsonResponse
    {
        $city = $this->masterDataService->storeCity($request);

        $this->auditLogService->log('admin.city_created', $request->user(), $city, ['name' => $city->name], null, $request);

        return response()->json(['data' => $city], 201);
    }

    public function updateCity(City $city, Request $request): JsonResponse
    {
        $city = $this->masterDataService->updateCity($city, $request);

        $this->auditLogService->log('admin.city_updated', $request->user(), $city, [], null, $request);

        return response()->json(['data' => $city]);
    }

    public function localities(Request $request): JsonResponse
    {
        $query = Locality::query()->with('city:id,name,slug')->orderBy('name');
        if ($request->filled('city_id')) {
            $query->where('city_id', (int) $request->input('city_id'));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeLocality(Request $request): JsonResponse
    {
        $locality = $this->masterDataService->storeLocality($request);

        $this->auditLogService->log('admin.locality_created', $request->user(), $locality, [], null, $request);

        return response()->json(['data' => $locality->load('city:id,name,slug')], 201);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => WorkspaceCategory::query()->with('subcategories')->orderBy('sort_order')->get(),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $category = $this->masterDataService->storeCategory($request);

        $this->auditLogService->log('admin.category_created', $request->user(), $category, ['code' => $category->code], null, $request);

        return response()->json(['data' => $category], 201);
    }

    public function storeSubcategory(Request $request): JsonResponse
    {
        $subcategory = $this->masterDataService->storeSubcategory($request);

        $this->auditLogService->log('admin.subcategory_created', $request->user(), $subcategory, ['code' => $subcategory->code], null, $request);

        return response()->json(['data' => $subcategory], 201);
    }

    public function amenities(): JsonResponse
    {
        return response()->json(['data' => Amenity::query()->orderBy('sort_order')->get()]);
    }

    public function storeAmenity(Request $request): JsonResponse
    {
        $amenity = $this->masterDataService->storeAmenity($request);

        $this->auditLogService->log('admin.amenity_created', $request->user(), $amenity, [], null, $request);

        return response()->json(['data' => $amenity], 201);
    }

    public function updateAmenity(Amenity $amenity, Request $request): JsonResponse
    {
        $amenity = $this->masterDataService->updateAmenity($amenity, $request);

        return response()->json(['data' => $amenity]);
    }
}
