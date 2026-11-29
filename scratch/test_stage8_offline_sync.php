<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Api\V1\SyncController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

echo "=== STAGE 8 OFFLINE SYNC & CLIENT INTEGRATION TEST ===\n\n";

DB::beginTransaction();

try {
    $syncController = $app->make(SyncController::class);

    $businessId = 'BUS-TMOMIA2JW637';
    $outletId = 'OUT-2UELLFXDG4DX';
    $user = User::first();
    if (!$user) {
        throw new \Exception("User not found");
    }

    $nowIso = now()->toIso8601String();

    // 1. Prepare offline commit bundle containing a batch, invoice item, and service recipe
    $testBatchId = 'BATCH-SYNC-' . strtoupper(Str::random(8));
    $testInvItemId = 'ITEM-SYNC-' . strtoupper(Str::random(8));
    $testRecipeId = 'RECIPE-SYNC-' . strtoupper(Str::random(8));

    $writes = [
        // Write 1: New Batch
        [
            'update' => [
                'name' => "inventory_batches/{$testBatchId}",
                'fields' => [
                    'id' => ['stringValue' => $testBatchId],
                    'businessId' => ['stringValue' => $businessId],
                    'outletId' => ['stringValue' => $outletId],
                    'productId' => ['stringValue' => 'CPM-006B2EA3340590B9'],
                    'variantId' => ['stringValue' => 'VAR_96cb20e4626618cf'],
                    'batchNumber' => ['stringValue' => 'LOT-SYNC-99'],
                    'costPerBaseUnit' => ['integerValue' => 21000],
                    'initialQuantity' => ['doubleValue' => 80.0],
                    'remainingQuantity' => ['doubleValue' => 80.0],
                    'mfgDate' => ['stringValue' => '2026-03-01'],
                    'expDate' => ['stringValue' => '2029-03-01'],
                    'status' => ['stringValue' => 'ACTIVE'],
                    'createdAt' => ['stringValue' => $nowIso],
                ],
            ],
        ],
        // Write 2: Service Recipe
        [
            'update' => [
                'name' => "service_recipes/{$testRecipeId}",
                'fields' => [
                    'id' => ['stringValue' => $testRecipeId],
                    'businessId' => ['stringValue' => $businessId],
                    'name' => ['stringValue' => 'Offline Synced Facial Recipe'],
                    'serviceProductId' => ['stringValue' => 'SRV-FACIAL-001'],
                    'status' => ['stringValue' => 'ACTIVE'],
                    'createdAt' => ['stringValue' => $nowIso],
                ],
            ],
        ],
    ];

    echo "[1] Submitting offline commit bundle with 2 documents...\n";
    $commitReq = Request::create('/api/v1/sync/commit', 'POST', [
        'writes' => $writes,
    ]);
    $commitReq->setUserResolver(fn() => $user);

    $commitResp = $syncController->commit($commitReq);
    if ($commitResp->getStatusCode() !== 200) {
        throw new \Exception("Sync commit failed: " . $commitResp->getContent());
    }
    echo "    Sync Commit HTTP 200: SUCCESS.\n";

    // 2. Verify Relational Persistence for inventory_batches
    $bRow = DB::table('inventory_batches')->where('id', $testBatchId)->first();
    if (!$bRow) {
        throw new \Exception("Batch row not inserted into inventory_batches table!");
    }
    echo "[2] Verified Batch Row in MySQL:\n";
    echo "    Batch Number: {$bRow->batch_number}\n";
    echo "    Cost Per Base Unit: {$bRow->cost_per_base_unit} paise\n";
    echo "    Initial Qty: {$bRow->initial_quantity}\n";
    echo "    Remaining Qty: {$bRow->remaining_quantity}\n";
    echo "    Variant ID: {$bRow->variant_id}\n";

    if ($bRow->batch_number !== 'LOT-SYNC-99' || $bRow->cost_per_base_unit !== 21000 || (float)$bRow->remaining_quantity !== 80.0) {
        throw new \Exception("Batch relational data mismatch!");
    }

    // 3. Verify Relational Persistence for service_recipes
    $rRow = DB::table('service_recipes')->where('id', $testRecipeId)->first();
    if (!$rRow) {
        throw new \Exception("Recipe row not inserted into service_recipes table!");
    }
    echo "[3] Verified Service Recipe in MySQL:\n";
    echo "    Name: {$rRow->name}\n";
    echo "    Service Product ID: {$rRow->service_product_id}\n";
    if ($rRow->name !== 'Offline Synced Facial Recipe') {
        throw new \Exception("Recipe relational data mismatch!");
    }

    // 4. Test Idempotency (Commit exact same bundle again)
    echo "[4] Testing Sync Idempotency (re-committing same bundle)...\n";
    $reCommitResp = $syncController->commit($commitReq);
    if ($reCommitResp->getStatusCode() !== 200) {
        throw new \Exception("Re-commit failed: " . $reCommitResp->getContent());
    }
    $batchCount = DB::table('inventory_batches')->where('id', $testBatchId)->count();
    $recipeCount = DB::table('service_recipes')->where('id', $testRecipeId)->count();
    if ($batchCount !== 1 || $recipeCount !== 1) {
        throw new \Exception("Idempotency violation: duplicate records created! Batch count: {$batchCount}, Recipe count: {$recipeCount}");
    }
    echo "    Idempotency Verified: 0 duplicate rows created.\n";

    // 5. Test Firestore-compatible getDocument endpoint
    echo "[5] Testing getDocument for collection 'inventory_batches'...\n";
    $getDocResp = $syncController->getDocument('inventory_batches', $testBatchId);
    if ($getDocResp->getStatusCode() !== 200) {
        throw new \Exception("getDocument failed: " . $getDocResp->getContent());
    }
    $docData = json_decode($getDocResp->getContent(), true);
    if (!isset($docData['fields']['batchNumber']['stringValue'])) {
        throw new \Exception("getDocument response missing Firestore wire format fields!");
    }
    echo "    Firestore Wire Format Output verified: batchNumber = " . $docData['fields']['batchNumber']['stringValue'] . "\n";

    // 6. Test runQuery structuredQuery endpoint
    echo "[6] Testing runQuery structuredQuery for active service recipes...\n";
    $queryReq = Request::create('/api/v1/sync/runQuery', 'POST', [
        'structuredQuery' => [
            'from' => [
                ['collectionId' => 'service_recipes'],
            ],
            'where' => [
                'fieldFilter' => [
                    'field' => ['fieldPath' => 'businessId'],
                    'op' => 'EQUAL',
                    'value' => ['stringValue' => $businessId],
                ],
            ],
        ],
    ]);
    $queryReq->setUserResolver(fn() => $user);
    $queryResp = $syncController->runQuery($queryReq);
    if ($queryResp->getStatusCode() !== 200) {
        throw new \Exception("runQuery failed: " . $queryResp->getContent());
    }
    $queryResults = json_decode($queryResp->getContent(), true);
    echo "    runQuery returned " . count($queryResults) . " document results in Firestore wire format.\n";

    echo "\n>>> [PASS] STAGE 8 OFFLINE SYNC & INTEGRATION VERIFIED SUCCESSFULLY! <<<\n";

} catch (\Throwable $e) {
    echo "\n>>> [FAIL] STAGE 8 FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo ">>> Staging database rolled back cleanly. <<<\n";
}
