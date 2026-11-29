<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreBrandRequest;
use App\Http\Requests\SuperAdmin\StoreBusinessTypeRequest;
use App\Http\Requests\SuperAdmin\StoreCategoryRequest;
use App\Http\Requests\SuperAdmin\StoreCentralProductRequest;
use App\Http\Requests\SuperAdmin\StoreOutletTypeRequest;
use App\Http\Requests\SuperAdmin\StoreSubcategoryRequest;
use App\Http\Requests\SuperAdmin\UpdateBrandRequest;
use App\Http\Requests\SuperAdmin\UpdateBusinessTypeRequest;
use App\Http\Requests\SuperAdmin\UpdateCategoryRequest;
use App\Http\Requests\SuperAdmin\UpdateCentralProductRequest;
use App\Http\Requests\SuperAdmin\UpdateOutletTypeRequest;
use App\Http\Requests\SuperAdmin\UpdateSubcategoryRequest;
use App\Http\Responses\ApiResponse;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\BusinessSubType;
use App\Models\BusinessType;
use App\Models\CentralProductMasterVerified;
use App\Models\ProductCategory;
use App\Models\ProductSubcategory;
use App\Services\MasterDataAuditService;
use App\Services\MasterDataDependencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminMasterDataController extends Controller
{
    public function __construct(
        protected MasterDataAuditService $auditService,
        protected MasterDataDependencyService $dependencyService
    ) {}

    // =========================================================================
    // 1. OVERVIEW & METRICS
    // =========================================================================

    public function overview(): JsonResponse
    {
        $totalBusinessTypes = BusinessType::where('is_deleted', false)->count();
        $activeBusinessTypes = BusinessType::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveBusinessTypes = $totalBusinessTypes - $activeBusinessTypes;

        $totalOutletTypes = BusinessSubType::where('is_deleted', false)->count();
        $activeOutletTypes = BusinessSubType::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveOutletTypes = $totalOutletTypes - $activeOutletTypes;

        $totalCategories = ProductCategory::where('is_deleted', false)->count();
        $activeCategories = ProductCategory::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveCategories = $totalCategories - $activeCategories;

        $totalSubcategories = ProductSubcategory::where('is_deleted', false)->count();
        $activeSubcategories = ProductSubcategory::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveSubcategories = $totalSubcategories - $activeSubcategories;

        $totalBrands = Brand::where('is_deleted', false)->count();
        $activeBrands = Brand::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveBrands = $totalBrands - $activeBrands;

        $totalProducts = CentralProductMasterVerified::where('is_deleted', false)->count();
        $activeProducts = CentralProductMasterVerified::where('is_deleted', false)
            ->where(fn($q) => $q->where('status', 'active')->orWhere('status', 'ACTIVE'))
            ->count();
        $inactiveProducts = $totalProducts - $activeProducts;
        $archivedProducts = CentralProductMasterVerified::where('is_deleted', true)->count();

        // Recent audit logs
        $recentChanges = AuditLog::orderByDesc('created_at')->limit(15)->get();

        return ApiResponse::success([
            'counts' => [
                'businessTypes' => [
                    'total' => $totalBusinessTypes,
                    'active' => $activeBusinessTypes,
                    'inactive' => $inactiveBusinessTypes,
                ],
                'outletTypes' => [
                    'total' => $totalOutletTypes,
                    'active' => $activeOutletTypes,
                    'inactive' => $inactiveOutletTypes,
                ],
                'categories' => [
                    'total' => $totalCategories,
                    'active' => $activeCategories,
                    'inactive' => $inactiveCategories,
                ],
                'subcategories' => [
                    'total' => $totalSubcategories,
                    'active' => $activeSubcategories,
                    'inactive' => $inactiveSubcategories,
                ],
                'brands' => [
                    'total' => $totalBrands,
                    'active' => $activeBrands,
                    'inactive' => $inactiveBrands,
                ],
                'products' => [
                    'total' => $totalProducts,
                    'active' => $activeProducts,
                    'inactive' => $inactiveProducts,
                    'archived' => $archivedProducts,
                ],
            ],
            'recentChanges' => $recentChanges,
        ], 'Master data overview retrieved successfully.');
    }

    // =========================================================================
    // 2. IMAGE UPLOAD
    // =========================================================================

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:5120'],
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $filename = 'master_' . Str::random(20) . '.' . $extension;
        $path = $file->storeAs('master_data', $filename, 'public');

        $url = asset('storage/' . $path);

        return ApiResponse::success([
            'url' => $url,
            'path' => $path,
            'filename' => $filename,
        ], 'Image uploaded successfully.');
    }

    // =========================================================================
    // 3. BUSINESS TYPES
    // =========================================================================

    public function businessTypes(Request $request): JsonResponse
    {
        $query = BusinessType::where('is_deleted', false);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $statusUpper = strtoupper($status);
            if ($statusUpper === 'ACTIVE') {
                $query->whereIn('status', ['active', 'ACTIVE']);
            } elseif ($statusUpper === 'INACTIVE') {
                $query->whereIn('status', ['inactive', 'INACTIVE']);
            }
        }

        $sort = $request->input('sort_by', 'display_order');
        $direction = strtolower($request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('name', 'asc');

        $perPage = (int) $request->input('per_page', 50);
        $businessTypes = $query->paginate($perPage);

        return ApiResponse::success($businessTypes, 'Business types retrieved successfully.');
    }

    public function storeBusinessType(StoreBusinessTypeRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('name'));
            $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($name);
            $id = 'BT-' . strtoupper(str_replace('-', '_', $slug));

            // Ensure unique ID
            if (BusinessType::where('id', $id)->exists()) {
                $id .= '-' . strtoupper(Str::random(4));
            }

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $description = $request->input('description');
            $iconUrl = $request->input('icon_url');
            $displayOrder = (int) $request->input('display_order', 0);
            $now = now();

            $payload = [
                'fields' => [
                    'id' => $id,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'icon' => $iconUrl,
                    'iconUrl' => $iconUrl,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'status' => $status,
                    'displayOrder' => $displayOrder,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "business_types/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $type = BusinessType::create([
                'id' => $id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'icon_url' => $iconUrl,
                'display_order' => $displayOrder,
                'status' => $status,
                'is_deleted' => false,
                'payload' => $payload,
                'document_path' => "business_types/$id",
            ]);

            $this->auditService->log('business_types', $id, 'CREATE', null, $type->toArray());

            return ApiResponse::success($type, 'Business type created successfully.', 201);
        });
    }

    public function updateBusinessType(string $id, UpdateBusinessTypeRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $type = BusinessType::findOrFail($id);
            $prev = $type->toArray();

            if ($request->has('name')) {
                $type->name = trim($request->input('name'));
            }
            if ($request->has('slug')) {
                $type->slug = Str::slug($request->input('slug'));
            } elseif ($request->has('name') && ! $type->slug) {
                $type->slug = Str::slug($type->name);
            }
            if ($request->has('description')) {
                $type->description = $request->input('description');
            }
            if ($request->has('icon_url')) {
                $type->icon_url = $request->input('icon_url');
            }
            if ($request->has('display_order')) {
                $type->display_order = (int) $request->input('display_order');
            }
            if ($request->has('status')) {
                $type->status = strtoupper($request->input('status'));
            }

            $isActive = in_array(strtoupper((string) $type->status), ['ACTIVE', 'active'], true);
            $now = now();

            $payload = $type->payload ?? [];
            $fields = $payload['fields'] ?? [];
            $fields['name'] = $type->name;
            $fields['slug'] = $type->slug;
            $fields['description'] = $type->description;
            $fields['icon'] = $type->icon_url;
            $fields['iconUrl'] = $type->icon_url;
            $fields['isActive'] = $isActive;
            $fields['status'] = $type->status;
            $fields['displayOrder'] = $type->display_order;
            $fields['updatedAt'] = $now->toIso8601String();

            $payload['fields'] = $fields;
            $payload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $type->payload = $payload;
            $type->save();

            $action = $request->has('status') && $request->only('status') === $request->all()
                ? ($isActive ? 'ACTIVATE' : 'DEACTIVATE')
                : 'UPDATE';

            $this->auditService->log('business_types', $id, $action, $prev, $type->toArray());

            return ApiResponse::success($type, 'Business type updated successfully.');
        });
    }

    public function destroyBusinessType(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $type = BusinessType::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateBusinessTypeDeletion($id);

            $prev = $type->toArray();
            $type->is_deleted = true;
            $type->status = 'INACTIVE';
            $type->save();

            // Detach associations
            $type->outletTypes()->detach();
            $type->categories()->detach();
            $type->brands()->detach();

            $this->auditService->log('business_types', $id, 'DELETE', $prev, null);

            return ApiResponse::success(null, 'Business type safely deleted.');
        });
    }

    // =========================================================================
    // 4. OUTLET TYPES
    // =========================================================================

    public function outletTypes(Request $request): JsonResponse
    {
        $query = BusinessSubType::with('businessTypes')->where('is_deleted', false);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $statusUpper = strtoupper($status);
            if ($statusUpper === 'ACTIVE') {
                $query->whereIn('status', ['active', 'ACTIVE']);
            } elseif ($statusUpper === 'INACTIVE') {
                $query->whereIn('status', ['inactive', 'INACTIVE']);
            }
        }

        if ($btId = $request->input('business_type_id')) {
            $query->whereHas('businessTypes', function ($q) use ($btId) {
                $q->where('business_types.id', $btId);
            });
        }

        $sort = $request->input('sort_by', 'display_order');
        $direction = strtolower($request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('name', 'asc');

        $perPage = (int) $request->input('per_page', 50);
        $outletTypes = $query->paginate($perPage);

        return ApiResponse::success($outletTypes, 'Outlet types retrieved successfully.');
    }

    public function storeOutletType(StoreOutletTypeRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('name'));
            $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($name);
            $id = 'BST-' . strtoupper(str_replace('-', '_', $slug));

            if (BusinessSubType::where('id', $id)->exists()) {
                $id .= '-' . strtoupper(Str::random(4));
            }

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $description = $request->input('description');
            $displayOrder = (int) $request->input('display_order', 0);
            $btIds = $request->input('business_type_ids', []);
            $now = now();

            $payload = [
                'fields' => [
                    'id' => $id,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'businessTypeId' => $btIds[0] ?? null,
                    'businessTypeIds' => $btIds,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'status' => $status,
                    'displayOrder' => $displayOrder,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "business_sub_types/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $outletType = BusinessSubType::create([
                'id' => $id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'display_order' => $displayOrder,
                'status' => $status,
                'is_deleted' => false,
                'payload' => $payload,
                'document_path' => "business_sub_types/$id",
            ]);

            $outletType->businessTypes()->sync($btIds);

            $this->auditService->log('outlet_types', $id, 'CREATE', null, $outletType->load('businessTypes')->toArray());

            return ApiResponse::success($outletType->load('businessTypes'), 'Outlet type created successfully.', 201);
        });
    }

    public function updateOutletType(string $id, UpdateOutletTypeRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $outletType = BusinessSubType::with('businessTypes')->findOrFail($id);
            $prev = $outletType->toArray();

            if ($request->has('name')) {
                $outletType->name = trim($request->input('name'));
            }
            if ($request->has('slug')) {
                $outletType->slug = Str::slug($request->input('slug'));
            } elseif ($request->has('name') && ! $outletType->slug) {
                $outletType->slug = Str::slug($outletType->name);
            }
            if ($request->has('description')) {
                $outletType->description = $request->input('description');
            }
            if ($request->has('display_order')) {
                $outletType->display_order = (int) $request->input('display_order');
            }
            if ($request->has('status')) {
                $outletType->status = strtoupper($request->input('status'));
            }

            if ($request->has('business_type_ids')) {
                $btIds = $request->input('business_type_ids');
                $outletType->businessTypes()->sync($btIds);
            }

            $isActive = in_array(strtoupper((string) $outletType->status), ['ACTIVE', 'active'], true);
            $now = now();
            $associatedBtIds = $outletType->businessTypes()->pluck('business_types.id')->toArray();

            $payload = $outletType->payload ?? [];
            $fields = $payload['fields'] ?? [];
            $fields['name'] = $outletType->name;
            $fields['slug'] = $outletType->slug;
            $fields['description'] = $outletType->description;
            $fields['businessTypeId'] = $associatedBtIds[0] ?? null;
            $fields['businessTypeIds'] = $associatedBtIds;
            $fields['isActive'] = $isActive;
            $fields['status'] = $outletType->status;
            $fields['displayOrder'] = $outletType->display_order;
            $fields['updatedAt'] = $now->toIso8601String();

            $payload['fields'] = $fields;
            $payload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $outletType->payload = $payload;
            $outletType->save();

            $action = $request->has('status') && $request->only('status') === $request->all()
                ? ($isActive ? 'ACTIVATE' : 'DEACTIVATE')
                : 'UPDATE';

            $this->auditService->log('outlet_types', $id, $action, $prev, $outletType->load('businessTypes')->toArray());

            return ApiResponse::success($outletType->load('businessTypes'), 'Outlet type updated successfully.');
        });
    }

    public function destroyOutletType(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $outletType = BusinessSubType::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateOutletTypeDeletion($id);

            $prev = $outletType->toArray();
            $outletType->is_deleted = true;
            $outletType->status = 'INACTIVE';
            $outletType->save();

            $outletType->businessTypes()->detach();

            $this->auditService->log('outlet_types', $id, 'DELETE', $prev, null);

            return ApiResponse::success(null, 'Outlet type safely deleted.');
        });
    }

    // =========================================================================
    // 5. PRODUCT CATEGORIES
    // =========================================================================

    public function categories(Request $request): JsonResponse
    {
        $query = ProductCategory::with(['businessTypes', 'subcategories'])->where('is_deleted', false);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $statusUpper = strtoupper($status);
            if ($statusUpper === 'ACTIVE') {
                $query->whereIn('status', ['active', 'ACTIVE']);
            } elseif ($statusUpper === 'INACTIVE') {
                $query->whereIn('status', ['inactive', 'INACTIVE']);
            }
        }

        if ($btId = $request->input('business_type_id')) {
            $query->whereHas('businessTypes', function ($q) use ($btId) {
                $q->where('business_types.id', $btId);
            });
        }

        $sort = $request->input('sort_by', 'display_order');
        $direction = strtolower($request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('name', 'asc');

        $perPage = (int) $request->input('per_page', 50);
        $categories = $query->paginate($perPage);

        return ApiResponse::success($categories, 'Categories retrieved successfully.');
    }

    public function storeCategory(StoreCategoryRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('name'));
            $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($name);
            $id = 'SYS_CAT_' . strtoupper(str_replace('-', '_', $slug));

            if (ProductCategory::where('id', $id)->exists()) {
                $id .= '_' . strtoupper(Str::random(4));
            }

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $description = $request->input('description');
            $iconUrl = $request->input('icon_url');
            $displayOrder = (int) $request->input('display_order', 0);
            $btIds = $request->input('business_type_ids', []);
            $now = now();

            $payload = [
                'fields' => [
                    'id' => $id,
                    'categoryId' => $id,
                    'name' => $name,
                    'categoryName' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'icon' => $iconUrl,
                    'imageUrl' => $iconUrl,
                    'businessTypeId' => $btIds[0] ?? null,
                    'businessTypeIds' => $btIds,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'status' => $status,
                    'displayOrder' => $displayOrder,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "product_categories/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $category = ProductCategory::create([
                'id' => $id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'icon_url' => $iconUrl,
                'display_order' => $displayOrder,
                'status' => $status,
                'is_deleted' => false,
                'payload' => $payload,
                'document_path' => "product_categories/$id",
            ]);

            if (! empty($btIds)) {
                $category->businessTypes()->sync($btIds);
            }

            $this->auditService->log('categories', $id, 'CREATE', null, $category->load('businessTypes')->toArray());

            return ApiResponse::success($category->load('businessTypes'), 'Category created successfully.', 201);
        });
    }

    public function updateCategory(string $id, UpdateCategoryRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $category = ProductCategory::with('businessTypes')->findOrFail($id);
            $prev = $category->toArray();

            if ($request->has('name')) {
                $category->name = trim($request->input('name'));
            }
            if ($request->has('slug')) {
                $category->slug = Str::slug($request->input('slug'));
            } elseif ($request->has('name') && ! $category->slug) {
                $category->slug = Str::slug($category->name);
            }
            if ($request->has('description')) {
                $category->description = $request->input('description');
            }
            if ($request->has('icon_url')) {
                $category->icon_url = $request->input('icon_url');
            }
            if ($request->has('display_order')) {
                $category->display_order = (int) $request->input('display_order');
            }
            if ($request->has('status')) {
                $category->status = strtoupper($request->input('status'));
            }

            if ($request->has('business_type_ids')) {
                $category->businessTypes()->sync($request->input('business_type_ids'));
            }

            $isActive = in_array(strtoupper((string) $category->status), ['ACTIVE', 'active'], true);
            $now = now();
            $associatedBtIds = $category->businessTypes()->pluck('business_types.id')->toArray();

            $payload = $category->payload ?? [];
            $fields = $payload['fields'] ?? [];
            $fields['name'] = $category->name;
            $fields['categoryName'] = $category->name;
            $fields['slug'] = $category->slug;
            $fields['description'] = $category->description;
            $fields['icon'] = $category->icon_url;
            $fields['imageUrl'] = $category->icon_url;
            $fields['businessTypeId'] = $associatedBtIds[0] ?? null;
            $fields['businessTypeIds'] = $associatedBtIds;
            $fields['isActive'] = $isActive;
            $fields['status'] = $category->status;
            $fields['displayOrder'] = $category->display_order;
            $fields['updatedAt'] = $now->toIso8601String();

            $payload['fields'] = $fields;
            $payload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $category->payload = $payload;
            $category->save();

            $action = $request->has('status') && $request->only('status') === $request->all()
                ? ($isActive ? 'ACTIVATE' : 'DEACTIVATE')
                : 'UPDATE';

            $this->auditService->log('categories', $id, $action, $prev, $category->load('businessTypes')->toArray());

            return ApiResponse::success($category->load('businessTypes'), 'Category updated successfully.');
        });
    }

    public function destroyCategory(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $category = ProductCategory::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateCategoryDeletion($id);

            $prev = $category->toArray();
            $category->is_deleted = true;
            $category->status = 'INACTIVE';
            $category->save();

            $category->businessTypes()->detach();
            $category->brands()->detach();

            $this->auditService->log('categories', $id, 'DELETE', $prev, null);

            return ApiResponse::success(null, 'Category safely deleted.');
        });
    }

    // =========================================================================
    // 6. PRODUCT SUBCATEGORIES
    // =========================================================================

    public function subcategories(Request $request): JsonResponse
    {
        $query = ProductSubcategory::with('category')->where('is_deleted', false);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $statusUpper = strtoupper($status);
            if ($statusUpper === 'ACTIVE') {
                $query->whereIn('status', ['active', 'ACTIVE']);
            } elseif ($statusUpper === 'INACTIVE') {
                $query->whereIn('status', ['inactive', 'INACTIVE']);
            }
        }

        if ($catId = $request->input('category_id')) {
            $query->where('category_id', $catId);
        }

        $sort = $request->input('sort_by', 'display_order');
        $direction = strtolower($request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('name', 'asc');

        $perPage = (int) $request->input('per_page', 50);
        $subcategories = $query->paginate($perPage);

        return ApiResponse::success($subcategories, 'Subcategories retrieved successfully.');
    }

    public function storeSubcategory(StoreSubcategoryRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('name'));
            $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($name);
            $catId = $request->input('category_id');
            $id = 'SYS_SUB_' . strtoupper(str_replace('-', '_', $slug));

            if (ProductSubcategory::where('id', $id)->exists()) {
                $id .= '_' . strtoupper(Str::random(4));
            }

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $description = $request->input('description');
            $displayOrder = (int) $request->input('display_order', 0);
            $now = now();

            $payload = [
                'fields' => [
                    'id' => $id,
                    'subcategoryId' => $id,
                    'categoryId' => $catId,
                    'name' => $name,
                    'subcategoryName' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'status' => $status,
                    'displayOrder' => $displayOrder,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "product_subcategories/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $subcategory = ProductSubcategory::create([
                'id' => $id,
                'category_id' => $catId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'display_order' => $displayOrder,
                'status' => $status,
                'is_deleted' => false,
                'payload' => $payload,
                'document_path' => "product_subcategories/$id",
            ]);

            $this->auditService->log('subcategories', $id, 'CREATE', null, $subcategory->load('category')->toArray());

            return ApiResponse::success($subcategory->load('category'), 'Subcategory created successfully.', 201);
        });
    }

    public function updateSubcategory(string $id, UpdateSubcategoryRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $subcategory = ProductSubcategory::with('category')->findOrFail($id);
            $prev = $subcategory->toArray();

            if ($request->has('category_id')) {
                $subcategory->category_id = $request->input('category_id');
            }
            if ($request->has('name')) {
                $subcategory->name = trim($request->input('name'));
            }
            if ($request->has('slug')) {
                $subcategory->slug = Str::slug($request->input('slug'));
            } elseif ($request->has('name') && ! $subcategory->slug) {
                $subcategory->slug = Str::slug($subcategory->name);
            }
            if ($request->has('description')) {
                $subcategory->description = $request->input('description');
            }
            if ($request->has('display_order')) {
                $subcategory->display_order = (int) $request->input('display_order');
            }
            if ($request->has('status')) {
                $subcategory->status = strtoupper($request->input('status'));
            }

            $isActive = in_array(strtoupper((string) $subcategory->status), ['ACTIVE', 'active'], true);
            $now = now();

            $payload = $subcategory->payload ?? [];
            $fields = $payload['fields'] ?? [];
            $fields['name'] = $subcategory->name;
            $fields['subcategoryName'] = $subcategory->name;
            $fields['categoryId'] = $subcategory->category_id;
            $fields['slug'] = $subcategory->slug;
            $fields['description'] = $subcategory->description;
            $fields['isActive'] = $isActive;
            $fields['status'] = $subcategory->status;
            $fields['displayOrder'] = $subcategory->display_order;
            $fields['updatedAt'] = $now->toIso8601String();

            $payload['fields'] = $fields;
            $payload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $subcategory->payload = $payload;
            $subcategory->save();

            $action = $request->has('status') && $request->only('status') === $request->all()
                ? ($isActive ? 'ACTIVATE' : 'DEACTIVATE')
                : 'UPDATE';

            $this->auditService->log('subcategories', $id, $action, $prev, $subcategory->load('category')->toArray());

            return ApiResponse::success($subcategory->load('category'), 'Subcategory updated successfully.');
        });
    }

    public function destroySubcategory(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $subcategory = ProductSubcategory::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateSubcategoryDeletion($id);

            $prev = $subcategory->toArray();
            $subcategory->is_deleted = true;
            $subcategory->status = 'INACTIVE';
            $subcategory->save();

            $this->auditService->log('subcategories', $id, 'DELETE', $prev, null);

            return ApiResponse::success(null, 'Subcategory safely deleted.');
        });
    }

    // =========================================================================
    // 7. BRANDS
    // =========================================================================

    public function brands(Request $request): JsonResponse
    {
        $query = Brand::with(['businessTypes', 'categories'])->where('is_deleted', false);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $statusUpper = strtoupper($status);
            if ($statusUpper === 'ACTIVE') {
                $query->whereIn('status', ['active', 'ACTIVE']);
            } elseif ($statusUpper === 'INACTIVE') {
                $query->whereIn('status', ['inactive', 'INACTIVE']);
            }
        }

        if ($btId = $request->input('business_type_id')) {
            $query->whereHas('businessTypes', function ($q) use ($btId) {
                $q->where('business_types.id', $btId);
            });
        }

        if ($catId = $request->input('category_id')) {
            $query->whereHas('categories', function ($q) use ($catId) {
                $q->where('product_categories.id', $catId);
            });
        }

        $sort = $request->input('sort_by', 'display_order');
        $direction = strtolower($request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('name', 'asc');

        $perPage = (int) $request->input('per_page', 50);
        $brands = $query->paginate($perPage);

        return ApiResponse::success($brands, 'Brands retrieved successfully.');
    }

    public function storeBrand(StoreBrandRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('name'));
            $slug = $request->input('slug') ? Str::slug($request->input('slug')) : Str::slug($name);
            $id = 'SYS_BRAND_' . strtoupper(str_replace('-', '_', $slug));

            if (Brand::where('id', $id)->exists()) {
                $id .= '_' . strtoupper(Str::random(4));
            }

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $description = $request->input('description');
            $logoUrl = $request->input('logo_url');
            $displayOrder = (int) $request->input('display_order', 0);
            $btIds = $request->input('business_type_ids', []);
            $catIds = $request->input('category_ids', []);
            $now = now();

            $payload = [
                'fields' => [
                    'id' => $id,
                    'brandId' => $id,
                    'name' => $name,
                    'brandName' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'logo' => $logoUrl,
                    'logoUrl' => $logoUrl,
                    'businessTypeId' => $btIds[0] ?? null,
                    'businessTypeIds' => $btIds,
                    'categoryIds' => $catIds,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'status' => $status,
                    'displayOrder' => $displayOrder,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "brands/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $brand = Brand::create([
                'id' => $id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'logo_url' => $logoUrl,
                'display_order' => $displayOrder,
                'status' => $status,
                'is_deleted' => false,
                'payload' => $payload,
                'document_path' => "brands/$id",
            ]);

            if (! empty($btIds)) {
                $brand->businessTypes()->sync($btIds);
            }
            if (! empty($catIds)) {
                $brand->categories()->sync($catIds);
            }

            $this->auditService->log('brands', $id, 'CREATE', null, $brand->load(['businessTypes', 'categories'])->toArray());

            return ApiResponse::success($brand->load(['businessTypes', 'categories']), 'Brand created successfully.', 201);
        });
    }

    public function updateBrand(string $id, UpdateBrandRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $brand = Brand::with(['businessTypes', 'categories'])->findOrFail($id);
            $prev = $brand->toArray();

            if ($request->has('name')) {
                $brand->name = trim($request->input('name'));
            }
            if ($request->has('slug')) {
                $brand->slug = Str::slug($request->input('slug'));
            } elseif ($request->has('name') && ! $brand->slug) {
                $brand->slug = Str::slug($brand->name);
            }
            if ($request->has('description')) {
                $brand->description = $request->input('description');
            }
            if ($request->has('logo_url')) {
                $brand->logo_url = $request->input('logo_url');
            }
            if ($request->has('display_order')) {
                $brand->display_order = (int) $request->input('display_order');
            }
            if ($request->has('status')) {
                $brand->status = strtoupper($request->input('status'));
            }

            if ($request->has('business_type_ids')) {
                $brand->businessTypes()->sync($request->input('business_type_ids'));
            }
            if ($request->has('category_ids')) {
                $brand->categories()->sync($request->input('category_ids'));
            }

            $isActive = in_array(strtoupper((string) $brand->status), ['ACTIVE', 'active'], true);
            $now = now();
            $associatedBtIds = $brand->businessTypes()->pluck('business_types.id')->toArray();
            $associatedCatIds = $brand->categories()->pluck('product_categories.id')->toArray();

            $payload = $brand->payload ?? [];
            $fields = $payload['fields'] ?? [];
            $fields['name'] = $brand->name;
            $fields['brandName'] = $brand->name;
            $fields['slug'] = $brand->slug;
            $fields['description'] = $brand->description;
            $fields['logo'] = $brand->logo_url;
            $fields['logoUrl'] = $brand->logo_url;
            $fields['businessTypeId'] = $associatedBtIds[0] ?? null;
            $fields['businessTypeIds'] = $associatedBtIds;
            $fields['categoryIds'] = $associatedCatIds;
            $fields['isActive'] = $isActive;
            $fields['status'] = $brand->status;
            $fields['displayOrder'] = $brand->display_order;
            $fields['updatedAt'] = $now->toIso8601String();

            $payload['fields'] = $fields;
            $payload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $brand->payload = $payload;
            $brand->save();

            $action = $request->has('status') && $request->only('status') === $request->all()
                ? ($isActive ? 'ACTIVATE' : 'DEACTIVATE')
                : 'UPDATE';

            $this->auditService->log('brands', $id, $action, $prev, $brand->load(['businessTypes', 'categories'])->toArray());

            return ApiResponse::success($brand->load(['businessTypes', 'categories']), 'Brand updated successfully.');
        });
    }

    public function destroyBrand(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $brand = Brand::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateBrandDeletion($id);

            $prev = $brand->toArray();
            $brand->is_deleted = true;
            $brand->status = 'INACTIVE';
            $brand->save();

            $brand->businessTypes()->detach();
            $brand->categories()->detach();

            $this->auditService->log('brands', $id, 'DELETE', $prev, null);

            return ApiResponse::success(null, 'Brand safely deleted.');
        });
    }

    // =========================================================================
    // 7. CENTRAL PRODUCT CATALOGUE MANAGEMENT (1,305+ PRODUCTS)
    // =========================================================================

    public function centralProducts(Request $request): JsonResponse
    {
        $query = CentralProductMasterVerified::query()->with(['brand', 'category', 'subcategory', 'businessType', 'businessSubType']);

        $filters = [
            'search' => $request->input('search'),
            'brand_id' => $request->input('brand_id'),
            'category_id' => $request->input('category_id'),
            'subcategory_id' => $request->input('subcategory_id'),
            'status' => $request->input('status'),
        ];

        $query->filter($filters);

        $sortBy = $request->input('sort_by', 'product_name');
        $sortOrder = strtolower($request->input('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['product_name', 'brand_name', 'category_name', 'subcategory_name', 'created_at', 'updated_at', 'display_order'];
        if (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('product_name', 'asc');
        }

        $perPage = min((int) $request->input('per_page', 20), 100);
        $products = $query->paginate($perPage);

        return ApiResponse::success($products, 'Central products retrieved successfully.');
    }

    public function showCentralProduct(string $id): JsonResponse
    {
        $product = CentralProductMasterVerified::with(['brand', 'category', 'subcategory', 'businessType', 'businessSubType'])
            ->findOrFail($id);

        return ApiResponse::success($product, 'Central product details retrieved successfully.');
    }

    public function storeCentralProduct(StoreCentralProductRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $name = trim($request->input('product_name'));
            $normalizedName = strtolower($name);
            $id = 'CPM-' . strtoupper(Str::random(16));
            while (CentralProductMasterVerified::where('id', $id)->exists()) {
                $id = 'CPM-' . strtoupper(Str::random(16));
            }

            $brand = Brand::find($request->input('brand_id'));
            $category = ProductCategory::find($request->input('category_id'));
            $subcategory = $request->input('subcategory_id') ? ProductSubcategory::find($request->input('subcategory_id')) : null;

            $brandName = $brand ? $brand->name : ($request->input('brand_name') ?? '');
            $categoryName = $category ? $category->name : ($request->input('category_name') ?? '');
            $subcategoryName = $subcategory ? $subcategory->name : ($request->input('subcategory_name') ?? '');

            $businessTypeId = $request->input('business_type_id') ?: ($category?->business_type_id ?: 'BT-HARDWARE');
            $businessSubTypeId = $request->input('business_sub_type_id') ?: 'BST-PAINTS';

            $status = strtoupper($request->input('status', 'ACTIVE'));
            $packSizes = $request->input('pack_sizes', []);
            $now = now();

            // Search tokens
            $tokens = array_values(array_unique(array_filter(array_merge(
                explode(' ', strtolower($name)),
                explode(' ', strtolower($brandName)),
                explode(' ', strtolower($categoryName)),
                explode(' ', strtolower($subcategoryName))
            ))));

            $payload = [
                'fields' => [
                    'id' => $id,
                    'masterProductId' => $id,
                    'productName' => $name,
                    'normalizedProductName' => $normalizedName,
                    'brandId' => $request->input('brand_id'),
                    'brandName' => $brandName,
                    'categoryId' => $request->input('category_id'),
                    'categoryName' => $categoryName,
                    'subcategoryId' => $request->input('subcategory_id'),
                    'subcategoryName' => $subcategoryName,
                    'businessTypeId' => $businessTypeId,
                    'businessSubTypeId' => $businessSubTypeId,
                    'seriesOrVariant' => $request->input('series_or_variant'),
                    'finish' => $request->input('finish'),
                    'colour' => $request->input('colour'),
                    'packSizes' => $packSizes,
                    'imageUrl' => $request->input('image_url'),
                    'description' => $request->input('description'),
                    'coverage' => $request->input('coverage'),
                    'warranty' => $request->input('warranty'),
                    'dryingRecoatTime' => $request->input('drying_recoat_time'),
                    'productUrl' => $request->input('product_url'),
                    'hsnCode' => $request->input('hsn_code'),
                    'gstRate' => $request->input('gst_rate'),
                    'baseUnitId' => $request->input('base_unit_id'),
                    'displayOrder' => (int) $request->input('display_order', 0),
                    'status' => $status,
                    'isActive' => in_array($status, ['ACTIVE', 'active'], true),
                    'mappingStatus' => 'READY',
                    'mappingConfidence' => 'HIGH',
                    'schemaVersion' => 2,
                    'rebuildVersion' => 'VERIFIED_V2',
                    'scopeType' => 'SYSTEM',
                    'searchTokens' => $tokens,
                    'createdAt' => $now->toIso8601String(),
                    'updatedAt' => $now->toIso8601String(),
                ],
                '_documentId' => $id,
                '_documentPath' => "central_product_master_verified/$id",
                '_createTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
                '_updateTime' => ['__type__' => 'timestamp', 'value' => $now->toIso8601String()],
            ];

            $product = CentralProductMasterVerified::create([
                'id' => $id,
                'document_path' => "central_product_master_verified/$id",
                'status' => $status,
                'is_deleted' => false,
                'product_name' => $name,
                'normalized_product_name' => $normalizedName,
                'brand_id' => $request->input('brand_id'),
                'brand_name' => $brandName,
                'category_id' => $request->input('category_id'),
                'category_name' => $categoryName,
                'subcategory_id' => $request->input('subcategory_id'),
                'subcategory_name' => $subcategoryName,
                'business_type_id' => $businessTypeId,
                'business_sub_type_id' => $businessSubTypeId,
                'series_or_variant' => $request->input('series_or_variant'),
                'finish' => $request->input('finish'),
                'colour' => $request->input('colour'),
                'pack_sizes' => $packSizes,
                'image_url' => $request->input('image_url'),
                'description' => $request->input('description'),
                'coverage' => $request->input('coverage'),
                'warranty' => $request->input('warranty'),
                'drying_recoat_time' => $request->input('drying_recoat_time'),
                'product_url' => $request->input('product_url'),
                'hsn_code' => $request->input('hsn_code'),
                'gst_rate' => $request->input('gst_rate'),
                'base_unit_id' => $request->input('base_unit_id'),
                'display_order' => (int) $request->input('display_order', 0),
                'payload' => $payload,
            ]);

            $this->auditService->log('central_products', $id, 'CREATE', null, $product->toArray());

            return ApiResponse::success(
                $product->load(['brand', 'category', 'subcategory', 'businessType', 'businessSubType']),
                'Central product created successfully.',
                201
            );
        });
    }

    public function updateCentralProduct(string $id, UpdateCentralProductRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($id, $request) {
            $product = CentralProductMasterVerified::findOrFail($id);
            $previous = $product->toArray();

            $updateData = [];
            $payloadFields = $product->payload['fields'] ?? [];

            if ($request->has('product_name')) {
                $name = trim($request->input('product_name'));
                $updateData['product_name'] = $name;
                $updateData['normalized_product_name'] = strtolower($name);
                $payloadFields['productName'] = $name;
                $payloadFields['normalizedProductName'] = strtolower($name);
            }

            if ($request->has('brand_id')) {
                $brandId = $request->input('brand_id');
                $brand = Brand::find($brandId);
                $updateData['brand_id'] = $brandId;
                $updateData['brand_name'] = $brand?->name ?? '';
                $payloadFields['brandId'] = $brandId;
                $payloadFields['brandName'] = $brand?->name ?? '';
            }

            if ($request->has('category_id')) {
                $catId = $request->input('category_id');
                $category = ProductCategory::find($catId);
                $updateData['category_id'] = $catId;
                $updateData['category_name'] = $category?->name ?? '';
                $payloadFields['categoryId'] = $catId;
                $payloadFields['categoryName'] = $category?->name ?? '';
            }

            if ($request->has('subcategory_id')) {
                $subId = $request->input('subcategory_id');
                $subcategory = $subId ? ProductSubcategory::find($subId) : null;
                $updateData['subcategory_id'] = $subId;
                $updateData['subcategory_name'] = $subcategory?->name ?? '';
                $payloadFields['subcategoryId'] = $subId;
                $payloadFields['subcategoryName'] = $subcategory?->name ?? '';
            }

            foreach ([
                'business_type_id' => 'businessTypeId',
                'business_sub_type_id' => 'businessSubTypeId',
                'series_or_variant' => 'seriesOrVariant',
                'finish' => 'finish',
                'colour' => 'colour',
                'image_url' => 'imageUrl',
                'description' => 'description',
                'coverage' => 'coverage',
                'warranty' => 'warranty',
                'drying_recoat_time' => 'dryingRecoatTime',
                'product_url' => 'productUrl',
                'hsn_code' => 'hsnCode',
                'gst_rate' => 'gstRate',
                'base_unit_id' => 'baseUnitId',
                'display_order' => 'displayOrder',
            ] as $col => $field) {
                if ($request->has($col)) {
                    $val = $request->input($col);
                    $updateData[$col] = $val;
                    $payloadFields[$field] = $val;
                }
            }

            if ($request->has('pack_sizes')) {
                $packSizes = $request->input('pack_sizes');
                $updateData['pack_sizes'] = $packSizes;
                $payloadFields['packSizes'] = $packSizes;
            }

            if ($request->has('status')) {
                $status = strtoupper($request->input('status'));
                $updateData['status'] = $status;
                $payloadFields['status'] = $status;
                $payloadFields['isActive'] = in_array($status, ['ACTIVE', 'active'], true);
            }

            if ($request->has('is_deleted')) {
                $isDeleted = (bool) $request->input('is_deleted');
                $updateData['is_deleted'] = $isDeleted;
            }

            $now = now();
            $payloadFields['updatedAt'] = $now->toIso8601String();

            $existingPayload = $product->payload ?: [];
            $existingPayload['fields'] = $payloadFields;
            $existingPayload['_updateTime'] = ['__type__' => 'timestamp', 'value' => $now->toIso8601String()];
            $updateData['payload'] = $existingPayload;

            $product->update($updateData);

            $this->auditService->log('central_products', $id, 'UPDATE', $previous, $product->toArray());

            return ApiResponse::success(
                $product->load(['brand', 'category', 'subcategory', 'businessType', 'businessSubType']),
                'Central product updated successfully.'
            );
        });
    }

    public function archiveCentralProduct(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $product = CentralProductMasterVerified::findOrFail($id);
            $previous = $product->toArray();

            $payload = $product->payload ?: [];
            $payload['fields']['status'] = 'INACTIVE';
            $payload['fields']['isActive'] = false;
            $payload['fields']['updatedAt'] = now()->toIso8601String();

            $product->update([
                'status' => 'INACTIVE',
                'is_deleted' => true,
                'payload' => $payload,
            ]);

            $this->auditService->log('central_products', $id, 'ARCHIVE', $previous, $product->toArray());

            return ApiResponse::success($product, 'Central product archived successfully.');
        });
    }

    public function restoreCentralProduct(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $product = CentralProductMasterVerified::findOrFail($id);
            $previous = $product->toArray();

            $payload = $product->payload ?: [];
            $payload['fields']['status'] = 'ACTIVE';
            $payload['fields']['isActive'] = true;
            $payload['fields']['updatedAt'] = now()->toIso8601String();

            $product->update([
                'status' => 'ACTIVE',
                'is_deleted' => false,
                'payload' => $payload,
            ]);

            $this->auditService->log('central_products', $id, 'RESTORE', $previous, $product->toArray());

            return ApiResponse::success($product, 'Central product restored successfully.');
        });
    }

    public function destroyCentralProduct(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $product = CentralProductMasterVerified::findOrFail($id);

            // Safe Deletion check
            $this->dependencyService->validateCentralProductDeletion($id);

            $previous = $product->toArray();

            $payload = $product->payload ?: [];
            $payload['fields']['status'] = 'INACTIVE';
            $payload['fields']['isActive'] = false;
            $payload['fields']['updatedAt'] = now()->toIso8601String();

            $product->update([
                'is_deleted' => true,
                'status' => 'INACTIVE',
                'payload' => $payload,
            ]);

            $this->auditService->log('central_products', $id, 'DELETE', $previous, null);

            return ApiResponse::success(null, 'Central product safely deleted.');
        });
    }

    // =========================================================================
    // 8. AUDIT LOGS
    // =========================================================================

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::orderByDesc('created_at');

        if ($module = $request->input('module')) {
            $query->where('module', $module);
        }

        if ($action = $request->input('action')) {
            $query->where('action', strtoupper($action));
        }

        if ($recordId = $request->input('record_id')) {
            $query->where('record_id', $recordId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('record_id', 'like', "%{$search}%")
                    ->orWhere('super_admin_id', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        $logs = $query->paginate($perPage);

        return ApiResponse::success($logs, 'Audit logs retrieved successfully.');
    }
}
