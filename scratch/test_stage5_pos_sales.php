<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\InvoiceCreationService;
use App\Services\InventoryStockService;
use App\Services\UnitConversionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

echo "=== STAGE 5 POS & SALES STOCK DEDUCTION INTEGRATION TEST ===\n\n";

DB::beginTransaction();

try {
    $unitSvc = new UnitConversionService();
    $stockSvc = new InventoryStockService($unitSvc);
    $invoiceSvc = new InvoiceCreationService($unitSvc);

    $businessId = 'BUS-TMOMIA2JW637';
    $outletId = 'OUT-2UELLFXDG4DX';
    $userId = 'USR-TEST-STAGE5';
    $productId = 'CPM-006B2EA3340590B9';
    $variantId = 'VAR_96cb20e4626618cf';

    // 1. Create two batches for FIFO testing
    $batch1Id = 'BATCH-FIFO-01-' . strtoupper(Str::random(6));
    $batch2Id = 'BATCH-FIFO-02-' . strtoupper(Str::random(6));

    // Batch 1 (older: Rs 180/L, 50L)
    DB::table('inventory_batches')->insert([
        'id' => $batch1Id,
        'document_path' => "inventory_batches/{$batch1Id}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'batch_number' => 'LOT-2026-A',
        'cost_per_base_unit' => 18000, // Rs 180/L in paise
        'initial_quantity' => 50.0,
        'remaining_quantity' => 50.0,
        'mfg_date' => '2026-01-01',
        'exp_date' => '2028-01-01',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => '2026-01-01 10:00:00',
        'updated_at' => '2026-01-01 10:00:00',
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-2026-A', 'initialQty' => 50.0]]),
    ]);

    // Batch 2 (newer: Rs 200/L, 100L)
    DB::table('inventory_batches')->insert([
        'id' => $batch2Id,
        'document_path' => "inventory_batches/{$batch2Id}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'batch_number' => 'LOT-2026-B',
        'cost_per_base_unit' => 20000, // Rs 200/L in paise
        'initial_quantity' => 100.0,
        'remaining_quantity' => 100.0,
        'mfg_date' => '2026-02-01',
        'exp_date' => '2028-02-01',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => '2026-02-01 10:00:00',
        'updated_at' => '2026-02-01 10:00:00',
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-2026-B', 'initialQty' => 100.0]]),
    ]);

    // Set stock balance to 150L
    $stockBalanceId = 'SB-TEST-' . strtoupper(Str::random(8));
    DB::table('stock_balances')->insert([
        'id' => $stockBalanceId,
        'document_path' => "stock_balances/{$stockBalanceId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'quantity_on_hand' => 150.0,
        'inventory_behaviour' => 'SEPARATE_VARIANT',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode([
            'fields' => [
                'currentStock' => 150000, // milli
                'quantityOnHand' => 150000,
                'stockScale' => 'MILLI',
                'inventoryBehaviour' => 'SEPARATE_VARIANT',
                'productId' => $productId,
                'variantId' => $variantId,
                'totalValue' => 2900000, // 50*180 + 100*200 = 9000 + 20000 = 29000 Rs
            ]
        ]),
    ]);

    echo "[1] Initialized FIFO batches: Batch1 (50L @ Rs 180), Batch2 (100L @ Rs 200). Total stock: 150L.\n";

    // 2. Perform sales invoice creation for 60L
    // Expect: Batch1 exhausted (50L @ Rs 180 = Rs 9000), Batch2 takes 10L @ Rs 200 = Rs 2000. Total COGS = Rs 11000.
    // Effective unit cost = 11000 / 60 = 183.33 -> 18333 paise.
    $invoiceData = [
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $userId,
        'invoice_type' => 'RETAIL',
        'tax_mode' => 'GST',
        'tax_structure' => 'INTRA_STATE',
        'cash_paise' => 2124000, // 60 * 300 = 18000 + 18% GST (3240) = 21240 Rs in paise
        'lines' => [
            [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'product_name' => 'Royal Glitz Interior Paint',
                'variant_name' => 'Royal Glitz 20L',
                'quantity' => 60.0, // 60 Litres
                'unit' => 'L',
                'unit_id' => 'SYS_UNIT_L',
                'conversion_factor' => 1.0,
                'unit_price_paise' => 30000, // Rs 300/L
                'discount_paise' => 0,
                'gst_rate_bps' => 1800,
                'price_includes_tax' => false,
                'track_stock' => true,
            ],
        ],
    ];

    $invoiceResult = $invoiceSvc->finalizeInvoice($invoiceData);
    $invoiceId = $invoiceResult['invoiceId'];
    echo "[2] Finalized Sales Invoice: {$invoiceId} (Sold 60L @ Rs 300/L)\n";

    // 3. Verify Batch deductions
    $b1 = DB::table('inventory_batches')->where('id', $batch1Id)->first();
    $b2 = DB::table('inventory_batches')->where('id', $batch2Id)->first();

    echo "[3] Batch 1 remaining: {$b1->remaining_quantity} L (Expected: 0.000)\n";
    echo "    Batch 2 remaining: {$b2->remaining_quantity} L (Expected: 90.000)\n";

    if (abs((float)$b1->remaining_quantity - 0.0) > 0.001) {
        throw new \Exception("Batch 1 remaining quantity incorrect: {$b1->remaining_quantity}");
    }
    if (abs((float)$b2->remaining_quantity - 90.0) > 0.001) {
        throw new \Exception("Batch 2 remaining quantity incorrect: {$b2->remaining_quantity}");
    }

    // 4. Verify Stock Balance
    $sb = DB::table('stock_balances')->where('id', $stockBalanceId)->first();
    echo "[4] Stock Balance remaining: {$sb->quantity_on_hand} L (Expected: 90.000)\n";
    if (abs((float)$sb->quantity_on_hand - 90.0) > 0.001) {
        throw new \Exception("Stock balance quantity incorrect: {$sb->quantity_on_hand}");
    }

    // 5. Verify Invoice Item effective base unit cost
    $item = DB::table('invoice_items')->where('invoice_id', $invoiceId)->first();
    echo "[5] Invoice Item Effective Base Unit Cost: {$item->effective_base_unit_cost} paise (Expected: 18333)\n";
    if ($item->effective_base_unit_cost !== 18333) {
        throw new \Exception("Invoice item effective base cost mismatch: {$item->effective_base_unit_cost}");
    }

    // 6. Verify Stock Movement
    $mov = DB::table('stock_movements')->where('reference_id', $invoiceId)->where('type', 'sale')->first();
    echo "[6] Stock Movement: ID={$mov->id}, QtyChange={$mov->qty_change}, BalanceAfter={$mov->balance_after}, EffectiveCost={$mov->effective_base_unit_cost}\n";
    if (abs((float)$mov->qty_change - (-60.0)) > 0.001) {
        throw new \Exception("Stock movement qty change mismatch: {$mov->qty_change}");
    }
    if (abs((float)$mov->balance_after - 90.0) > 0.001) {
        throw new \Exception("Stock movement balance after mismatch: {$mov->balance_after}");
    }

    // 7. Verify Salon Service Recipe Consumption (Rule 7)
    echo "\n--- Testing Salon BOM Recipe Consumption ---\n";
    $serviceProductId = 'SRV-HAIR-SPA-01';
    $recipeId = 'RECIPE-SALON-01';

    // Create a recipe for Hair Spa: consumes 50ml shampoo + 30ml conditioner
    DB::table('service_recipes')->insert([
        'id' => $recipeId,
        'business_id' => $businessId,
        'name' => 'Hair Spa Deluxe Treatment',
        'service_product_id' => $serviceProductId,
        'service_variant_id' => null,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['name' => 'Hair Spa Deluxe Treatment']]),
    ]);

    // Raw ingredient: Shampoo (base unit ML, 5000ml in stock)
    $shampooProdId = 'ING-SHAMPOO-01';
    $shampooSbId = 'SB-SHAMPOO-' . strtoupper(Str::random(6));
    DB::table('stock_balances')->insert([
        'id' => $shampooSbId,
        'document_path' => "stock_balances/{$shampooSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $shampooProdId,
        'variant_id' => $shampooProdId,
        'quantity_on_hand' => 5000.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 5000000, 'productId' => $shampooProdId, 'variantId' => $shampooProdId]]),
    ]);

    // Recipe Item: 50 ML shampoo per 1 Hair Spa service
    DB::table('service_recipe_items')->insert([
        'id' => 'RCI-' . strtoupper(Str::random(12)),
        'recipe_id' => $recipeId,
        'consumed_product_id' => $shampooProdId,
        'consumed_variant_id' => $shampooProdId,
        'consumed_quantity' => 50.0,
        'unit_id' => 'SYS_UNIT_ML',
        'conversion_factor' => 1.0,
        'base_quantity' => 50.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Sell 2 Hair Spa services
    $serviceInvoiceData = [
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $userId,
        'invoice_type' => 'RETAIL',
        'tax_mode' => 'GST',
        'tax_structure' => 'INTRA_STATE',
        'cash_paise' => 354000, // 2 * 1500 = 3000 + 18% GST (540) = 3540 Rs in paise
        'lines' => [
            [
                'product_id' => $serviceProductId,
                'variant_id' => null,
                'product_name' => 'Hair Spa Deluxe Treatment',
                'quantity' => 2.0, // 2 services
                'unit' => 'SERVICE',
                'unit_id' => 'SYS_UNIT_SERVICE',
                'conversion_factor' => 1.0,
                'unit_price_paise' => 150000, // Rs 1,500/service
                'discount_paise' => 0,
                'gst_rate_bps' => 1800,
                'price_includes_tax' => false,
                'track_stock' => false, // Service itself is not tracked directly
            ],
        ],
    ];

    $srvInvoiceResult = $invoiceSvc->finalizeInvoice($serviceInvoiceData);
    echo "[7] Finalized Salon Service Invoice: {$srvInvoiceResult['invoiceId']} (2 Hair Spa Services)\n";

    // Verify shampoo stock deduction: 5000 - (50 * 2) = 4900 ML
    $shampooSb = DB::table('stock_balances')->where('id', $shampooSbId)->first();
    echo "[8] Shampoo Stock Balance remaining: {$shampooSb->quantity_on_hand} ML (Expected: 4900.000)\n";
    if (abs((float)$shampooSb->quantity_on_hand - 4900.0) > 0.001) {
        throw new \Exception("Shampoo stock balance mismatch after service consumption: {$shampooSb->quantity_on_hand}");
    }

    echo "\n>>> [PASS] STAGE 5 POS SALES & FIFO DEDUCTION VERIFIED SUCCESSFULLY! <<<\n";

} catch (\Throwable $e) {
    echo "\n>>> [FAIL] STAGE 5 FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo ">>> Staging database rolled back cleanly. <<<\n";
}
