<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Api\V1\ServiceRecipeController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

echo "=== STAGE 7 SERVICE RECIPES & MULTI-INDUSTRY BOM TEST ===\n\n";

DB::beginTransaction();

try {
    $controller = $app->make(ServiceRecipeController::class);
    $businessId = 'BUS-TMOMIA2JW637';

    $user = User::first();
    if (!$user) {
        throw new \Exception("User not found");
    }

    // 1. Create a Salon Recipe: Keratin Treatment
    echo "[1] Testing Service Recipe Creation (Salon Keratin Treatment)...\n";
    $salonReq = Request::create('/api/v1/service-recipes', 'POST', [
        'business_id' => $businessId,
        'name' => 'Keratin Hair Smoothing Treatment',
        'service_product_id' => 'SRV-KERATIN-001',
        'description' => 'Professional salon grade keratin hair treatment',
        'status' => 'ACTIVE',
        'items' => [
            [
                'consumed_product_id' => 'ING-KERATIN-SERUM',
                'consumed_quantity' => 60.0,
                'unit_id' => 'SYS_UNIT_ML',
                'conversion_factor' => 1.0,
            ],
            [
                'consumed_product_id' => 'ING-CLARIFYING-SHAMPOO',
                'consumed_quantity' => 40.0,
                'unit_id' => 'SYS_UNIT_ML',
                'conversion_factor' => 1.0,
            ],
        ],
    ]);
    $salonReq->setUserResolver(fn() => $user);

    $createResp = $controller->store($salonReq);
    if ($createResp->getStatusCode() !== 201) {
        throw new \Exception("Failed to create salon recipe: " . $createResp->getContent());
    }
    $createdData = json_decode($createResp->getContent(), true)['data'];
    $recipeId = $createdData['id'];
    echo "    Created Recipe ID: {$recipeId} with " . count($createdData['items']) . " BOM items.\n";

    // 2. Test Show Endpoint
    echo "[2] Testing Show Recipe by ID...\n";
    $showReq = Request::create("/api/v1/service-recipes/{$recipeId}", 'GET');
    $showReq->setUserResolver(fn() => $user);
    $showResp = $controller->show($recipeId, $showReq);
    $showData = json_decode($showResp->getContent(), true)['data'];

    if ($showData['name'] !== 'Keratin Hair Smoothing Treatment') {
        throw new \Exception("Recipe name mismatch in show: {$showData['name']}");
    }
    echo "    Verified Recipe Name: '{$showData['name']}'\n";

    // 3. Test Update Endpoint
    echo "[3] Testing Recipe Update...\n";
    $updReq = Request::create("/api/v1/service-recipes/{$recipeId}", 'PUT', [
        'name' => 'Keratin Hair Smoothing Treatment (Pro Max)',
        'items' => [
            [
                'consumed_product_id' => 'ING-KERATIN-SERUM',
                'consumed_quantity' => 75.0,
                'unit_id' => 'SYS_UNIT_ML',
                'conversion_factor' => 1.0,
            ],
            [
                'consumed_product_id' => 'ING-CLARIFYING-SHAMPOO',
                'consumed_quantity' => 50.0,
                'unit_id' => 'SYS_UNIT_ML',
                'conversion_factor' => 1.0,
            ],
            [
                'consumed_product_id' => 'ING-ARGAN-OIL',
                'consumed_quantity' => 15.0,
                'unit_id' => 'SYS_UNIT_ML',
                'conversion_factor' => 1.0,
            ],
        ],
    ]);
    $updReq->setUserResolver(fn() => $user);
    $updResp = $controller->update($recipeId, $updReq);
    $updData = json_decode($updResp->getContent(), true)['data'];

    if ($updData['name'] !== 'Keratin Hair Smoothing Treatment (Pro Max)') {
        throw new \Exception("Recipe name update mismatch: {$updData['name']}");
    }
    if (count($updData['items']) !== 3) {
        throw new \Exception("Recipe items count mismatch after update: " . count($updData['items']));
    }
    echo "    Updated Name: '{$updData['name']}', Items count: " . count($updData['items']) . "\n";

    // 4. Test Hotel Operation Recipe (Amenities consumption)
    echo "[4] Testing Hotel Amenities Recipe Creation...\n";
    $hotelReq = Request::create('/api/v1/service-recipes', 'POST', [
        'business_id' => $businessId,
        'name' => 'Deluxe Suite Stay Night Package',
        'service_product_id' => 'SRV-HOTEL-DELUXE-SUITE',
        'description' => 'Complimentary room amenities consumed per night of occupancy',
        'status' => 'ACTIVE',
        'items' => [
            [
                'consumed_product_id' => 'ING-MINERAL-WATER-1L',
                'consumed_quantity' => 2.0,
                'unit_id' => 'SYS_UNIT_BOTTLE',
                'conversion_factor' => 1.0,
            ],
            [
                'consumed_product_id' => 'ING-BATH-AMENITIES-KIT',
                'consumed_quantity' => 1.0,
                'unit_id' => 'SYS_UNIT_KIT',
                'conversion_factor' => 1.0,
            ],
            [
                'consumed_product_id' => 'ING-COFFEE-TEA-SACHETS',
                'consumed_quantity' => 4.0,
                'unit_id' => 'SYS_UNIT_NOS',
                'conversion_factor' => 1.0,
            ],
        ],
    ]);
    $hotelReq->setUserResolver(fn() => $user);
    $hotelResp = $controller->store($hotelReq);
    $hotelData = json_decode($hotelResp->getContent(), true)['data'];
    $hotelRecipeId = $hotelData['id'];
    echo "    Created Hotel Recipe ID: {$hotelRecipeId} with 3 amenities.\n";

    // 5. Test Index Listing
    echo "[5] Testing Index Listing for Business...\n";
    $indexReq = Request::create('/api/v1/service-recipes', 'GET', ['business_id' => $businessId]);
    $indexReq->setUserResolver(fn() => $user);
    $indexResp = $controller->index($indexReq);
    $listData = json_decode($indexResp->getContent(), true)['data'];

    if (count($listData) < 2) {
        throw new \Exception("Expected at least 2 recipes in list, got: " . count($listData));
    }
    echo "    Retrieved " . count($listData) . " active recipes successfully.\n";

    // 6. Test Soft Delete
    echo "[6] Testing Soft Delete...\n";
    $delResp = $controller->destroy($recipeId);
    if ($delResp->getStatusCode() !== 200) {
        throw new \Exception("Delete failed: " . $delResp->getContent());
    }

    $deletedInDb = DB::table('service_recipes')->where('id', $recipeId)->first();
    if (!$deletedInDb->is_deleted || $deletedInDb->status !== 'INACTIVE') {
        throw new \Exception("Soft delete flag not set properly in DB");
    }
    echo "    Successfully verified soft delete (is_deleted=1, status=INACTIVE).\n";

    echo "\n>>> [PASS] STAGE 7 SERVICE RECIPES & INDUSTRY MODELS VERIFIED SUCCESSFULLY! <<<\n";

} catch (\Throwable $e) {
    echo "\n>>> [FAIL] STAGE 7 FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo ">>> Staging database rolled back cleanly. <<<\n";
}
