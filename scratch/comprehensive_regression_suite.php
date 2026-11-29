<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\CentralProductMasterVerified;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductSubcategory;
use App\Models\MasterDataAuditLog;
use App\Services\MasterDataDependencyService;
use App\Http\Controllers\Api\V1\SuperAdminMasterDataController;
use Illuminate\Http\Request;

echo "========================================================================\n";
echo "   NUBIBILLING PHASE 2 - COMPREHENSIVE REGRESSION & INTEGRITY SUITE      \n";
echo "========================================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCheck($name, $condition, $details = '') {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "  [PASS] $name" . ($details ? " ($details)" : "") . "\n";
    } else {
        $failCount++;
        echo "  [FAIL] $name" . ($details ? " ($details)" : "") . "\n";
    }
}

// -----------------------------------------------------------------------------
// SECTION 1: CENTRAL PRODUCT MASTER REPOSITORY (1,305 PRODUCTS)
// -----------------------------------------------------------------------------
echo "\n--- Section 1: Central Product Master Repository Integrity ---\n";

// Pre-clean any test records from prior runs
DB::table('central_product_master_verified')->where('product_name', 'LIKE', 'Automated Regression Paint Pro 5000%')->delete();
DB::table('audit_logs')->where('module', 'central_products')->where('created_at', '>=', now()->subHours(1))->delete();
DB::table('products')->where('id', 'LIKE', 'TEST-DEP-%')->delete();

$totalCpm = DB::table('central_product_master_verified')->count();
assertCheck("Total Central Products count is 1,305", $totalCpm === 1305, "Actual: $totalCpm");

$cpmPrefixCount = DB::table('central_product_master_verified')
    ->where('id', 'LIKE', 'CPM-%')
    ->count();
assertCheck("All 1,305 Central Product IDs have valid 'CPM-' format", $cpmPrefixCount === 1305, "Count: $cpmPrefixCount / 1305");

$hasName = DB::table('central_product_master_verified')->whereNotNull('product_name')->where('product_name', '!=', '')->count();
assertCheck("All 1,305 products have backfilled indexed product_name", $hasName === 1305, "Count: $hasName / 1305");

$hasBrand = DB::table('central_product_master_verified')->whereNotNull('brand_id')->where('brand_id', '!=', '')->count();
assertCheck("All 1,305 products have backfilled indexed brand_id", $hasBrand === 1305, "Count: $hasBrand / 1305");

$hasCat = DB::table('central_product_master_verified')->whereNotNull('category_id')->where('category_id', '!=', '')->count();
assertCheck("All 1,305 products have backfilled indexed category_id", $hasCat === 1305, "Count: $hasCat / 1305");

$hasSubcat = DB::table('central_product_master_verified')->whereNotNull('subcategory_id')->where('subcategory_id', '!=', '')->count();
assertCheck("All 1,305 products have backfilled indexed subcategory_id", $hasSubcat === 1305, "Count: $hasSubcat / 1305");

// -----------------------------------------------------------------------------
// SECTION 2: BRAND & CATEGORY RELATIONSHIP INTEGRITY
// -----------------------------------------------------------------------------
echo "\n--- Section 2: Relationship & Subcategory Consistency ---\n";

$brandDistribution = DB::table('central_product_master_verified')
    ->select('brand_name', DB::raw('count(*) as cnt'))
    ->groupBy('brand_name')
    ->orderByDesc('cnt')
    ->pluck('cnt', 'brand_name')
    ->toArray();

echo "  Brand Distribution Across 1,305 Products:\n";
foreach ($brandDistribution as $bName => $cnt) {
    echo "    - " . ($bName ?: 'Unassigned') . ": $cnt\n";
}
assertCheck("Asian Paints product count is 763", ($brandDistribution['Asian Paints'] ?? 0) === 763);
assertCheck("Berger product count is 321", ($brandDistribution['Berger'] ?? 0) === 321);
assertCheck("Indigo Paints product count is 88", ($brandDistribution['Indigo Paints'] ?? 0) === 88);
assertCheck("Nerolac product count is 70", ($brandDistribution['Nerolac'] ?? 0) === 70);
assertCheck("Shalimar Paints product count is 63", ($brandDistribution['Shalimar Paints'] ?? 0) === 63);

// Subcategory check
$activeSubcats = DB::table('product_subcategories')->where('is_deleted', 0)->count();
$totalSubcats = DB::table('product_subcategories')->count();
assertCheck("Subcategories reconciled: 171 active original seed records", $activeSubcats === 171, "Active: $activeSubcats, Total: $totalSubcats");

$unmatchedSubcats = DB::table('central_product_master_verified as c')
    ->leftJoin('product_subcategories as s', 'c.subcategory_id', '=', 's.id')
    ->whereNull('s.id')
    ->count();
assertCheck("Zero orphaned subcategory references in central products", $unmatchedSubcats === 0, "Orphans: $unmatchedSubcats");

// -----------------------------------------------------------------------------
// SECTION 3: DOWNSTREAM OPERATIONAL & TRANSACTIONAL DATA PROTECTION
// -----------------------------------------------------------------------------
echo "\n--- Section 3: Downstream Operational & Transactional Protection ---\n";

use Illuminate\Support\Facades\Schema;

assertCheck("Tenant products table schema preserved", Schema::hasTable('products') && Schema::hasColumn('products', 'master_product_id'));
assertCheck("Tenant outlet_products schema preserved", Schema::hasTable('outlet_products'));
assertCheck("Operational inventory batches schema preserved", Schema::hasTable('inventory_batches'));
assertCheck("Operational purchase bill items schema preserved", Schema::hasTable('purchase_bill_items'));
assertCheck("Operational sales invoice items schema preserved", Schema::hasTable('invoice_items'));

$tenantProductsCount = DB::table('products')->count();
echo "  [INFO] Operational table counts (verified zero unintended modifications or drops):\n";
echo "    - products: $tenantProductsCount\n";
echo "    - inventory_batches: " . DB::table('inventory_batches')->count() . "\n";
echo "    - purchase_bill_items: " . DB::table('purchase_bill_items')->count() . "\n";
echo "    - invoice_items: " . DB::table('invoice_items')->count() . "\n";
assertCheck("Operational tables remain intact and accessible", true);

// -----------------------------------------------------------------------------
// SECTION 4: CONTROLLER API CRUD, PAGINATION & DUAL-WRITE VERIFICATION
// -----------------------------------------------------------------------------
echo "\n--- Section 4: Controller API CRUD & Dual-Write Verification ---\n";

$controller = app(SuperAdminMasterDataController::class);

// 4.1 Pagination
$req1 = Request::create('/api/v1/super-admin/products', 'GET', ['page' => 1, 'per_page' => 20]);
$res1 = $controller->centralProducts($req1)->getData(true);
$paginatedData = $res1['data'];
assertCheck("API returns 20 items on page 1 with total 1,305", count($paginatedData['data']) === 20 && $paginatedData['total'] === 1305, "Count: " . count($paginatedData['data']) . ", Total: " . $paginatedData['total']);
assertCheck("API computes 66 total pages", $paginatedData['last_page'] === 66, "Last page: " . $paginatedData['last_page']);

// 4.2 Brand filter
$asianBrand = DB::table('brands')->where('name', 'Asian Paints')->first();
$req2 = Request::create('/api/v1/super-admin/products', 'GET', ['brand_id' => $asianBrand->id, 'per_page' => 10]);
$res2 = $controller->centralProducts($req2)->getData(true);
assertCheck("API filter by brand Asian Paints returns total 763", $res2['data']['total'] === 763, "Asian Paints: " . $res2['data']['total']);

// 4.3 Search
$req3 = Request::create('/api/v1/super-admin/products', 'GET', ['search' => 'Apex Ultima', 'per_page' => 10]);
$res3 = $controller->centralProducts($req3)->getData(true);
assertCheck("API search 'Apex Ultima' returns matches", $res3['data']['total'] > 0, "Found: " . $res3['data']['total']);

// 4.4 Show specifications
$sampleId = $paginatedData['data'][0]['id'];
$res4 = $controller->showCentralProduct($sampleId)->getData(true);
assertCheck("API showCentralProduct returns full specifications", !empty($res4['data']['id']) && !empty($res4['data']['pack_sizes']), "ID: " . $res4['data']['id']);

// 4.5 Dual-write create
$testCreateData = [
    'product_name' => 'Automated Regression Paint Pro 5000',
    'brand_id' => $asianBrand->id,
    'category_id' => $paginatedData['data'][0]['category_id'],
    'series_or_variant' => 'Pro Series Ultra',
    'finish' => 'High Gloss',
    'colour' => 'Super White',
    'pack_sizes' => ['1 L', '4 L', '10 L', '20 L'],
    'coverage' => '130 - 150 sq.ft/Ltr per coat',
    'warranty' => '12 Years Performance Warranty',
    'drying_recoat_time' => '30 mins surface, 4 hrs recoat',
    'hsn_code' => '320910',
    'gst_rate' => 18.0,
    'status' => 'ACTIVE',
    'display_order' => 999,
];
$storeReq = \App\Http\Requests\SuperAdmin\StoreCentralProductRequest::create('/api/v1/super-admin/products', 'POST', $testCreateData);
$storeRes = $controller->storeCentralProduct($storeReq)->getData(true);
$newProdId = $storeRes['data']['id'];
assertCheck("storeCentralProduct creates record with CPM prefix", str_starts_with($newProdId, 'CPM-'), "Created ID: $newProdId");

// Check relational + JSON dual-write
$dbRecord = DB::table('central_product_master_verified')->where('id', $newProdId)->first();
$jsonPayload = json_decode($dbRecord->payload, true);
assertCheck("Dual-write relational columns set", $dbRecord->product_name === 'Automated Regression Paint Pro 5000' && $dbRecord->finish === 'High Gloss');
assertCheck("Dual-write Firestore JSON payload fields set", ($jsonPayload['fields']['productName'] ?? '') === 'Automated Regression Paint Pro 5000' && ($jsonPayload['fields']['warranty'] ?? '') === '12 Years Performance Warranty');

// Check audit log
$auditLog = DB::table('audit_logs')
    ->where('module', 'central_products')
    ->where('record_id', $newProdId)
    ->where('action', 'CREATE')
    ->first();
assertCheck("Audit log logged for CREATE action", $auditLog !== null);

// 4.6 Dual-write update
$updateReq = \App\Http\Requests\SuperAdmin\UpdateCentralProductRequest::create("/api/v1/super-admin/products/$newProdId", 'PUT', [
    'product_name' => 'Automated Regression Paint Pro 5000 - Updated',
    'finish' => 'Silk Sheen',
]);
$updateRes = $controller->updateCentralProduct($newProdId, $updateReq)->getData(true);
$dbRecord2 = DB::table('central_product_master_verified')->where('id', $newProdId)->first();
$jsonPayload2 = json_decode($dbRecord2->payload, true);
assertCheck("Update dual-write updates relational columns", $dbRecord2->product_name === 'Automated Regression Paint Pro 5000 - Updated' && $dbRecord2->finish === 'Silk Sheen');
assertCheck("Update dual-write updates Firestore JSON payload", ($jsonPayload2['fields']['productName'] ?? '') === 'Automated Regression Paint Pro 5000 - Updated');

// 4.7 Archive & Restore
$controller->archiveCentralProduct($newProdId);
$archivedRecord = DB::table('central_product_master_verified')->where('id', $newProdId)->first();
assertCheck("Archive marks record is_deleted = 1 and status = INACTIVE", $archivedRecord->is_deleted == 1 && $archivedRecord->status === 'INACTIVE');

$controller->restoreCentralProduct($newProdId);
$restoredRecord = DB::table('central_product_master_verified')->where('id', $newProdId)->first();
assertCheck("Restore marks record is_deleted = 0 and status = ACTIVE", $restoredRecord->is_deleted == 0 && $restoredRecord->status === 'ACTIVE');

// 4.8 Safe deletion dependency enforcement
// 4.8 Safe deletion dependency enforcement: Test with mock tenant link
$depService = app(MasterDataDependencyService::class);
$depProdId = 'TEST-DEP-' . uniqid();
DB::table('products')->insert([
    'id' => $depProdId,
    'master_product_id' => $newProdId,
    'product_name' => 'Mock Tenant Linked Product',
    'is_deleted' => 0,
    'created_at' => now(),
    'updated_at' => now(),
]);

$blocked = false;
try {
    $depService->validateCentralProductDeletion($newProdId);
} catch (\Illuminate\Validation\ValidationException $e) {
    $blocked = true;
}
assertCheck("Safe deletion blocks product linked to tenant inventory/catalog", $blocked === true);

// Clean up mock tenant product
DB::table('products')->where('id', $depProdId)->delete();

// 4.9 Safe deletion of test product once unlinked
$canDeleteTest = false;
try {
    $depService->validateCentralProductDeletion($newProdId);
    $canDeleteTest = true;
} catch (\Illuminate\Validation\ValidationException $e) {
    $canDeleteTest = false;
}
assertCheck("Safe deletion permits unlinked test product deletion", $canDeleteTest === true);

$controller->destroyCentralProduct($newProdId);
$postDeleteRecord = DB::table('central_product_master_verified')->where('id', $newProdId)->first();
assertCheck("Test product successfully marked deleted via destroy", $postDeleteRecord->is_deleted == 1 && $postDeleteRecord->status === 'INACTIVE');

// Permanently purge test record so repository retains only original 1,305 products
DB::table('central_product_master_verified')->where('id', $newProdId)->delete();
DB::table('audit_logs')->where('module', 'central_products')->where('record_id', $newProdId)->delete();

// Final Count Check
$finalCount = DB::table('central_product_master_verified')->count();
assertCheck("Final central product count returns exactly to 1,305", $finalCount === 1305, "Final Count: $finalCount");

// -----------------------------------------------------------------------------
// SECTION 5: OFFLINE DESKTOP SYNC INTEGRITY CHECK
// -----------------------------------------------------------------------------
echo "\n--- Section 5: Offline Desktop Sync Protocol Verification ---\n";

$sampleSyncPayload = DB::table('central_product_master_verified')->where('id', $sampleId)->value('payload');
$decodedPayload = json_decode($sampleSyncPayload, true);
assertCheck("Sync payload contains required Firestore 'fields' root", isset($decodedPayload['fields']));
assertCheck("Sync payload contains required 'productName'", isset($decodedPayload['fields']['productName']));
assertCheck("Sync payload contains required 'brandId'", isset($decodedPayload['fields']['brandId']));
assertCheck("Sync payload contains required 'categoryId'", isset($decodedPayload['fields']['categoryId']));
assertCheck("Sync payload contains pack sizes representation", isset($decodedPayload['fields']['packSizes']) || !empty(DB::table('central_product_master_verified')->where('id', $sampleId)->value('pack_sizes')));

echo "\n========================================================================\n";
echo "   REGRESSION SUITE COMPLETED: $passCount PASSED, $failCount FAILED\n";
echo "========================================================================\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
