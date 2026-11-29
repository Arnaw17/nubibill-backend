<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\InvoiceCreationService;
use App\Services\InventoryStockService;
use App\Services\ReturnService;
use App\Services\UnitConversionService;
use App\Http\Controllers\Api\V1\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

echo "=== STAGE 6 RETURNS, COGS & PROFIT REPORTING INTEGRATION TEST ===\n\n";

DB::beginTransaction();

try {
    $unitSvc = new UnitConversionService();
    $stockSvc = new InventoryStockService($unitSvc);
    $invoiceSvc = new InvoiceCreationService($unitSvc);
    $returnSvc = new ReturnService();

    $businessId = 'BUS-TMOMIA2JW637';
    $outletId = 'OUT-2UELLFXDG4DX';
    $productId = 'CPM-006B2EA3340590B9';
    $variantId = 'VAR_96cb20e4626618cf';

    $user = User::first();
    if (!$user) {
        throw new \Exception("User not found");
    }

    // 1. Setup batch of 100L @ Rs 200/L
    $batchId = 'BATCH-RET-' . strtoupper(Str::random(8));
    DB::table('inventory_batches')->insert([
        'id' => $batchId,
        'document_path' => "inventory_batches/{$batchId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'batch_number' => 'LOT-RET-2026',
        'cost_per_base_unit' => 20000, // Rs 200
        'initial_quantity' => 100.0,
        'remaining_quantity' => 100.0,
        'mfg_date' => '2026-01-01',
        'exp_date' => '2028-01-01',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-RET-2026']]),
    ]);

    $sbId = 'SB-RET-' . strtoupper(Str::random(8));
    DB::table('stock_balances')->insert([
        'id' => $sbId,
        'document_path' => "stock_balances/{$sbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'quantity_on_hand' => 100.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 100000, 'productId' => $productId, 'variantId' => $variantId]]),
    ]);

    echo "[1] Initialized stock balance: 100L and Batch: {$batchId} (100L @ Rs 200/L)\n";

    // 2. Finalize sale of 40L
    $invoiceData = [
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'tax_mode' => 'GST',
        'tax_structure' => 'INTRA_STATE',
        'cash_paise' => 1416000, // 40 * 300 = 12000 + 18% GST (2160) = 14160 Rs in paise
        'lines' => [
            [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'product_name' => 'Royal Glitz Interior Paint',
                'variant_name' => 'Royal Glitz 20L',
                'quantity' => 40.0,
                'unit' => 'L',
                'unit_id' => 'SYS_UNIT_L',
                'conversion_factor' => 1.0,
                'unit_price_paise' => 30000,
                'discount_paise' => 0,
                'gst_rate_bps' => 1800,
                'price_includes_tax' => false,
                'track_stock' => true,
            ],
        ],
    ];

    $invRes = $invoiceSvc->finalizeInvoice($invoiceData);
    $invoiceId = $invRes['invoiceId'];
    $invItem = DB::table('invoice_items')->where('invoice_id', $invoiceId)->first();

    $bAfterSale = DB::table('inventory_batches')->where('id', $batchId)->first();
    echo "[2] Sold 40L. Batch remaining: {$bAfterSale->remaining_quantity} L (Expected: 60.000)\n";
    if (abs((float)$bAfterSale->remaining_quantity - 60.0) > 0.001) {
        throw new \Exception("Batch remaining after sale mismatch: {$bAfterSale->remaining_quantity}");
    }

    // 3. Process Sales Return of 10L (Rule 9: return to original batch)
    $returnData = [
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'type' => 'sale_return',
        'original_bill_id' => $invoiceId,
        'inventory_destination' => 'NEW_INVENTORY',
        'refund_mode' => 'cash',
        'items' => [
            [
                'original_bill_item_id' => $invItem->id,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'qty_returned' => 10.0,
                'unit_price' => 300.0,
                'discount_amount' => 0,
                'tax_rate' => 18.0,
                'condition' => 'resalable',
                'restock' => true,
                'batch_id' => $batchId,
            ],
        ],
    ];

    $returnRecord = $returnSvc->createReturn($returnData, $user);
    echo "[3] Processed Sales Return {$returnRecord->return_no} for 10L resalable.\n";

    // 4. Verify batch restored to 70L
    $bAfterRet = DB::table('inventory_batches')->where('id', $batchId)->first();
    echo "[4] Batch remaining after return: {$bAfterRet->remaining_quantity} L (Expected: 70.000)\n";
    if (abs((float)$bAfterRet->remaining_quantity - 70.0) > 0.001) {
        throw new \Exception("Batch remaining after return mismatch: {$bAfterRet->remaining_quantity}");
    }

    // 5. Verify stock balance restored from 60L to 70L
    $sbAfterRet = DB::table('stock_balances')->where('id', $sbId)->first();
    echo "[5] Stock balance after return: {$sbAfterRet->quantity_on_hand} L (Expected: 70.000)\n";
    if (abs((float)$sbAfterRet->quantity_on_hand - 70.0) > 0.001) {
        throw new \Exception("Stock balance after return mismatch: {$sbAfterRet->quantity_on_hand}");
    }

    // 6. Test Profit & Loss Report with Perpetual COGS
    $reportController = $app->make(ReportController::class);
    $req = Request::create('/api/v1/reports/profit-loss', 'GET', [
        'business_id' => $businessId,
        'start_date' => date('Y-m-01'),
        'end_date' => date('Y-m-d'),
    ]);
    $req->setUserResolver(fn() => $user);

    $plResponse = $reportController->profitLoss($req);
    $plData = json_decode($plResponse->getContent(), true)['data'];

    echo "[6] Profit & Loss Report Output:\n";
    echo "    Net Sales: Rs " . $plData['netSalesRupees'] . "\n";
    echo "    Sales Returns: Rs " . $plData['salesReturnsRupees'] . "\n";
    echo "    Perpetual COGS: Rs " . $plData['perpetualCogsRupees'] . " (Effective cost x sold base qty)\n";
    echo "    Perpetual Gross Profit: Rs " . $plData['perpetualGrossProfitRupees'] . "\n";

    if ($plData['perpetualCogsPaise'] <= 0) {
        throw new \Exception("Perpetual COGS was not calculated: {$plData['perpetualCogsPaise']}");
    }

    echo "\n>>> [PASS] STAGE 6 RETURNS, COGS & PROFIT REPORTING VERIFIED SUCCESSFULLY! <<<\n";

} catch (\Throwable $e) {
    echo "\n>>> [FAIL] STAGE 6 FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo ">>> Staging database rolled back cleanly. <<<\n";
}
