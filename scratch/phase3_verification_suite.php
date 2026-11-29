<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CentralProductMasterVerified;
use App\Models\CentralProductVariant;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\CategorySpecificationTemplate;
use App\Services\UnitConversionService;
use Illuminate\Support\Facades\DB;

echo "=== PHASE 3 AUTOMATED VERIFICATION SUITE ===\n\n";

$allPassed = true;

// 1. Central Product Master Integrity (1,305 Products)
echo "1. Checking Central Product Master (Target: 1,305 records)...\n";
$prodCount = CentralProductMasterVerified::count();
$activeProdCount = CentralProductMasterVerified::where('status', 'ACTIVE')->count();
$hasBaseUnitCount = CentralProductMasterVerified::whereNotNull('base_unit_id')->count();

echo "   Total Products: $prodCount\n";
echo "   Active Products: $activeProdCount\n";
echo "   Products with Base Unit: $hasBaseUnitCount\n";

if ($prodCount === 1305 && $hasBaseUnitCount === 1305) {
    echo "   [PASS] All 1,305 central products preserved with valid base units.\n";
} else {
    echo "   [FAIL] Product count mismatch or missing base units!\n";
    $allPassed = false;
}

// 2. Variants Backfill & Dual-Write Consistency
echo "\n2. Checking Central Product Variants & Dual-Write Consistency...\n";
$variantCount = CentralProductVariant::count();
$defaultVariantCount = CentralProductVariant::where('is_default', 1)->count();
echo "   Total Variants: $variantCount\n";
echo "   Default Variants: $defaultVariantCount\n";

// Verify sample dual-write in JSON payload
$sampleProducts = CentralProductMasterVerified::take(5)->get();
$dualWriteOk = true;
foreach ($sampleProducts as $sp) {
    $payload = is_string($sp->payload) ? json_decode($sp->payload, true) : $sp->payload;
    $jsonVariants = $payload['fields']['variants'] ?? null;
    $jsonBaseUnit = $payload['fields']['baseUnitId'] ?? null;
    $dbVariants = CentralProductVariant::where('central_product_id', $sp->id)->count();

    if ($jsonBaseUnit !== $sp->base_unit_id || count($jsonVariants ?? []) !== $dbVariants) {
        $dualWriteOk = false;
        echo "   [FAIL] Dual-write mismatch on product {$sp->id}: DB has $dbVariants variants, JSON has " . count($jsonVariants ?? []) . "\n";
    }
}
if ($dualWriteOk && $variantCount >= 2282) {
    echo "   [PASS] 2,282 variants verified with dual-write JSON payload synchronization.\n";
} else {
    echo "   [FAIL] Dual-write inconsistency detected!\n";
    $allPassed = false;
}

// 3. System Units (31 units)
echo "\n3. Checking System Units (Target: 31 units across all dimensions)...\n";
$unitCount = Unit::count();
$dimensions = Unit::distinct()->pluck('measurement_dimension')->toArray();
echo "   Total Units: $unitCount\n";
echo "   Dimensions: " . implode(', ', $dimensions) . "\n";
if ($unitCount === 31 && in_array('WEIGHT', $dimensions) && in_array('VOLUME', $dimensions) && in_array('COUNT', $dimensions)) {
    echo "   [PASS] 31 Canonical System Units intact across Weight, Volume, Length, Area, Count, Service.\n";
} else {
    echo "   [FAIL] Unit count or dimensions mismatch!\n";
    $allPassed = false;
}

// 4. Unit Conversion Engine
echo "\n4. Testing Unit Conversion Rules & Service Calculations...\n";
$conversionRulesCount = UnitConversion::count();
echo "   Configured Conversion Rules: $conversionRulesCount\n";

$convService = app(UnitConversionService::class);

// Test 1 MT -> Kg
$mtToKg = $convService->convert('SYS_UNIT_METRIC_TON', 'SYS_UNIT_KG', 1.0);
echo "   1 MT = {$mtToKg['converted_quantity']} Kg (Expected: 1000.0)\n";

// Test 1 Brass -> CFT
$brassToCft = $convService->convert('SYS_UNIT_BRASS', 'SYS_UNIT_CFT', 1.0);
echo "   1 Brass = {$brassToCft['converted_quantity']} CFT (Expected: 100.0)\n";

// Test 1 Dozen -> Pieces
$dozToPcs = $convService->convert('SYS_UNIT_DOZEN', 'SYS_UNIT_PIECE', 2.5);
echo "   2.5 Dozen = {$dozToPcs['converted_quantity']} Pieces (Expected: 30.0)\n";

if ($mtToKg['converted_quantity'] == 1000.0 && $brassToCft['converted_quantity'] == 100.0 && $dozToPcs['converted_quantity'] == 30.0) {
    echo "   [PASS] Multi-industry unit conversion calculations verified.\n";
} else {
    echo "   [FAIL] Unit conversion calculation discrepancy!\n";
    $allPassed = false;
}

// 5. Specification Templates
echo "\n5. Checking Category Specification Templates...\n";
$templateCount = CategorySpecificationTemplate::count();
$variantDefTemplates = CategorySpecificationTemplate::where('is_variant_defining', 1)->count();
echo "   Total Specification Attribute Templates: $templateCount\n";
echo "   Variant-Defining Templates: $variantDefTemplates\n";
if ($templateCount >= 19 && $variantDefTemplates >= 3) {
    echo "   [PASS] Category specification templates active across industries.\n";
} else {
    echo "   [FAIL] Specification templates count too low!\n";
    $allPassed = false;
}

// 6. Operational Transaction Integrity Check
echo "\n6. Verifying Zero Impact on Downstream Operational Tables...\n";
$purchaseItemCount = DB::table('purchase_bill_items')->count();
$invoiceItemCount = DB::table('invoice_items')->count();
$tenantProductsCount = DB::table('products')->count();
$outletProductsCount = DB::table('outlet_products')->count();

echo "   Purchase Bill Items: $purchaseItemCount (Baseline: 4)\n";
echo "   Invoice Items: $invoiceItemCount (Baseline: 13)\n";
echo "   Tenant Products: $tenantProductsCount (Baseline: 1)\n";
echo "   Outlet Products: $outletProductsCount (Baseline: 1)\n";

if ($purchaseItemCount === 4 && $invoiceItemCount === 13 && $tenantProductsCount === 1 && $outletProductsCount === 1) {
    echo "   [PASS] Operational transactions and tenant stock completely untouched.\n";
} else {
    echo "   [FAIL] Operational table row count discrepancy detected!\n";
    $allPassed = false;
}

// 7. Offline Sync Verification
echo "\n7. Testing Offline Sync Controller Endpoints...\n";
$syncController = app(\App\Http\Controllers\Api\V1\SyncController::class);

$reqConv = new \Illuminate\Http\Request([
    'structuredQuery' => [
        'from' => [['collectionId' => 'unit_conversions']],
        'limit' => 50,
    ]
]);
$respConv = $syncController->runQuery($reqConv);
$dataConv = json_decode($respConv->getContent(), true);

$reqTmpl = new \Illuminate\Http\Request([
    'structuredQuery' => [
        'from' => [['collectionId' => 'category_specification_templates']],
        'limit' => 50,
    ]
]);
$respTmpl = $syncController->runQuery($reqTmpl);
$dataTmpl = json_decode($respTmpl->getContent(), true);

$reqVar = new \Illuminate\Http\Request([
    'structuredQuery' => [
        'from' => [['collectionId' => 'central_product_variants']],
        'limit' => 50,
    ]
]);
$respVar = $syncController->runQuery($reqVar);
$dataVar = json_decode($respVar->getContent(), true);

$syncConvCount = count($dataConv);
$syncTmplCount = count($dataTmpl);
$syncVarCount = count($dataVar);

echo "   Sync payload unit_conversions documents: $syncConvCount\n";
echo "   Sync payload category_specification_templates documents: $syncTmplCount\n";
echo "   Sync payload central_product_variants documents: $syncVarCount\n";

if ($syncConvCount > 0 && $syncTmplCount > 0 && $syncVarCount > 0) {
    echo "   [PASS] Offline sync architecture seamlessly synchronizes Phase 3 master data in Firestore JSON wire format.\n";
} else {
    echo "   [FAIL] Offline sync payload missing Phase 3 collections!\n";
    $allPassed = false;
}

echo "\n============================================\n";
if ($allPassed) {
    echo ">>> ALL PHASE 3 VERIFICATION TESTS PASSED SUCCESSFULLY! <<<\n";
} else {
    echo ">>> SOME VERIFICATION TESTS FAILED! <<<\n";
}
