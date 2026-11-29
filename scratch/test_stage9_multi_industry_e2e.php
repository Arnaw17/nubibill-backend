<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\InvoiceCreationService;
use App\Services\InventoryStockService;
use App\Services\UnitConversionService;
use App\Services\ReturnService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

echo "========================================================================\n";
echo "=== STAGE 9 MULTI-INDUSTRY END-TO-END AUTOMATED REGRESSION SUITE ===\n";
echo "========================================================================\n\n";

DB::beginTransaction();

try {
    $unitSvc = new UnitConversionService();
    $stockSvc = new InventoryStockService($unitSvc);
    $invoiceSvc = new InvoiceCreationService($unitSvc);
    $returnSvc = new ReturnService();

    $businessId = 'BUS-TMOMIA2JW637';
    $outletId = 'OUT-2UELLFXDG4DX';
    $user = User::first();
    if (!$user) {
        throw new \Exception("User not found");
    }

    $passCount = 0;

    // -------------------------------------------------------------
    // TEST 1: PAINT INDUSTRY (Separate Variant Stock)
    // -------------------------------------------------------------
    echo "[TEST 1: PAINT] Separate Variant Stock (20L Drum & 1L Can)...\n";
    $paintProdId = 'CPM-006B2EA3340590B9';
    $paintVar20L = 'VAR_96cb20e4626618cf';

    // Initialize 20L variant stock: 100L
    $sbPaintId = 'SB-PAINT-' . strtoupper(Str::random(6));
    DB::table('stock_balances')->insert([
        'id' => $sbPaintId,
        'document_path' => "stock_balances/{$sbPaintId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $paintProdId,
        'variant_id' => $paintVar20L,
        'quantity_on_hand' => 100.0,
        'inventory_behaviour' => 'SEPARATE_VARIANT',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 100000, 'productId' => $paintProdId, 'variantId' => $paintVar20L, 'inventoryBehaviour' => 'SEPARATE_VARIANT']]),
    ]);

    // Batch for paint
    $bPaintId = 'BATCH-PAINT-' . strtoupper(Str::random(6));
    DB::table('inventory_batches')->insert([
        'id' => $bPaintId,
        'document_path' => "inventory_batches/{$bPaintId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $paintProdId,
        'variant_id' => $paintVar20L,
        'batch_number' => 'LOT-PAINT-01',
        'cost_per_base_unit' => 20000, // Rs 200/L
        'initial_quantity' => 100.0,
        'remaining_quantity' => 100.0,
        'mfg_date' => '2026-01-01',
        'exp_date' => '2029-01-01',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-PAINT-01']]),
    ]);

    // Sell 20 Litres
    $invPaint = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 708000, // 20 * 300 = 6000 + 18% = 7080
        'lines' => [[
            'product_id' => $paintProdId,
            'variant_id' => $paintVar20L,
            'product_name' => 'Royal Glitz 20L',
            'quantity' => 20.0,
            'unit' => 'L',
            'unit_id' => 'SYS_UNIT_LITRE',
            'conversion_factor' => 1.0,
            'unit_price_paise' => 30000,
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbPaintAfter = DB::table('stock_balances')->where('id', $sbPaintId)->value('quantity_on_hand');
    $bPaintAfter = DB::table('inventory_batches')->where('id', $bPaintId)->value('remaining_quantity');
    if (abs((float)$sbPaintAfter - 80.0) > 0.001 || abs((float)$bPaintAfter - 80.0) > 0.001) {
        throw new \Exception("Paint stock deduction failed: SB={$sbPaintAfter}, Batch={$bPaintAfter}");
    }
    echo "    >>> PASS: Paint 20L sold, stock updated 100L -> 80L, Batch 100L -> 80L.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 2: STEEL INDUSTRY (Shared Stock: MT -> KG conversion)
    // -------------------------------------------------------------
    echo "\n[TEST 2: STEEL] Shared Stock Conversion (MT -> KG)...\n";
    $steelProdId = 'CPM-STEEL-TMT-12MM';
    $steelSbId = 'SB-STEEL-' . strtoupper(Str::random(6));

    // Base stock: 5000 KG (5 MT)
    DB::table('stock_balances')->insert([
        'id' => $steelSbId,
        'document_path' => "stock_balances/{$steelSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $steelProdId,
        'variant_id' => $steelProdId,
        'quantity_on_hand' => 5000.0, // KG
        'inventory_behaviour' => 'SHARED_STOCK',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 5000000, 'productId' => $steelProdId, 'variantId' => $steelProdId, 'inventoryBehaviour' => 'SHARED_STOCK']]),
    ]);

    // Batch: 5000 KG @ Rs 60/KG = 6000 paise
    $bSteelId = 'BATCH-STEEL-' . strtoupper(Str::random(6));
    DB::table('inventory_batches')->insert([
        'id' => $bSteelId,
        'document_path' => "inventory_batches/{$bSteelId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $steelProdId,
        'variant_id' => $steelProdId,
        'batch_number' => 'HEAT-TMT-884',
        'cost_per_base_unit' => 6000, // Rs 60/KG
        'initial_quantity' => 5000.0,
        'remaining_quantity' => 5000.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['batchNumber' => 'HEAT-TMT-884']]),
    ]);

    // Sell 1.5 MT (conversion_factor = 1000, baseQty = 1500 KG)
    $invSteel = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 12390000, // 1.5 MT * Rs 70,000/MT = 105,000 + 18% = 123,900 Rs
        'lines' => [[
            'product_id' => $steelProdId,
            'variant_id' => null,
            'product_name' => 'TMT 550D Rebar 12mm',
            'quantity' => 1.5, // 1.5 Metric Tonnes
            'unit' => 'MT',
            'unit_id' => 'SYS_UNIT_METRIC_TON',
            'conversion_factor' => 1000.0, // 1 MT = 1000 KG
            'quantity_base' => 1500.0,
            'unit_price_paise' => 7000000, // Rs 70,000/MT
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbSteelAfter = DB::table('stock_balances')->where('id', $steelSbId)->value('quantity_on_hand');
    $bSteelAfter = DB::table('inventory_batches')->where('id', $bSteelId)->value('remaining_quantity');
    if (abs((float)$sbSteelAfter - 3500.0) > 0.001 || abs((float)$bSteelAfter - 3500.0) > 0.001) {
        throw new \Exception("Steel shared stock deduction failed: SB={$sbSteelAfter}, Batch={$bSteelAfter}");
    }
    echo "    >>> PASS: Steel 1.5 MT sold (1500 KG base), stock updated 5000 KG -> 3500 KG.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 3: CEMENT INDUSTRY (Shared Stock: MT -> Bags conversion)
    // -------------------------------------------------------------
    echo "\n[TEST 3: CEMENT] Shared Stock Conversion (MT -> Bags)...\n";
    $cementProdId = 'CPM-CEMENT-PPC';
    $cementSbId = 'SB-CEMENT-' . strtoupper(Str::random(6));

    // Base stock: 200 Bags
    DB::table('stock_balances')->insert([
        'id' => $cementSbId,
        'document_path' => "stock_balances/{$cementSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $cementProdId,
        'variant_id' => $cementProdId,
        'quantity_on_hand' => 200.0, // Bags
        'inventory_behaviour' => 'SHARED_STOCK',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 200000, 'productId' => $cementProdId, 'variantId' => $cementProdId]]),
    ]);

    // Batch: 200 Bags @ Rs 350/Bag = 35000 paise
    $bCementId = 'BATCH-CEMENT-' . strtoupper(Str::random(6));
    DB::table('inventory_batches')->insert([
        'id' => $bCementId,
        'document_path' => "inventory_batches/{$bCementId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $cementProdId,
        'variant_id' => $cementProdId,
        'batch_number' => 'LOT-CEM-002',
        'cost_per_base_unit' => 35000,
        'initial_quantity' => 200.0,
        'remaining_quantity' => 200.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-CEM-002']]),
    ]);

    // Sell 2 MT (conversion_factor = 20 Bags/MT, baseQty = 40 Bags)
    $invCement = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 1982400, // 40 Bags * Rs 420 = 16800 + 18% = 19824 Rs
        'lines' => [[
            'product_id' => $cementProdId,
            'variant_id' => null,
            'product_name' => 'UltraTech Weather Plus Cement',
            'quantity' => 2.0, // 2 MT
            'unit' => 'MT',
            'unit_id' => 'SYS_UNIT_METRIC_TON',
            'conversion_factor' => 20.0, // 1 MT = 20 Bags
            'quantity_base' => 40.0,
            'unit_price_paise' => 840000, // Rs 8,400/MT (Rs 420/Bag)
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbCementAfter = DB::table('stock_balances')->where('id', $cementSbId)->value('quantity_on_hand');
    $bCementAfter = DB::table('inventory_batches')->where('id', $bCementId)->value('remaining_quantity');
    if (abs((float)$sbCementAfter - 160.0) > 0.001 || abs((float)$bCementAfter - 160.0) > 0.001) {
        throw new \Exception("Cement stock deduction failed: SB={$sbCementAfter}, Batch={$bCementAfter}");
    }
    echo "    >>> PASS: Cement 2 MT sold (40 Bags base), stock updated 200 Bags -> 160 Bags.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 4: SAND & GRAVEL INDUSTRY (Brass -> CFT Conversion)
    // -------------------------------------------------------------
    echo "\n[TEST 4: SAND] Shared Stock Conversion (Brass -> CFT)...\n";
    $sandProdId = 'CPM-RIVER-SAND';
    $sandSbId = 'SB-SAND-' . strtoupper(Str::random(6));

    // Base stock: 1000 CFT (10 Brass)
    DB::table('stock_balances')->insert([
        'id' => $sandSbId,
        'document_path' => "stock_balances/{$sandSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $sandProdId,
        'variant_id' => $sandProdId,
        'quantity_on_hand' => 1000.0, // CFT
        'inventory_behaviour' => 'SHARED_STOCK',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 1000000, 'productId' => $sandProdId, 'variantId' => $sandProdId]]),
    ]);

    // Batch: 1000 CFT @ Rs 45/CFT = 4500 paise
    $bSandId = 'BATCH-SAND-' . strtoupper(Str::random(6));
    DB::table('inventory_batches')->insert([
        'id' => $bSandId,
        'document_path' => "inventory_batches/{$bSandId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $sandProdId,
        'variant_id' => $sandProdId,
        'batch_number' => 'LOT-SAND-44',
        'cost_per_base_unit' => 4500,
        'initial_quantity' => 1000.0,
        'remaining_quantity' => 1000.0,
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['batchNumber' => 'LOT-SAND-44']]),
    ]);

    // Sell 3.5 Brass (350 CFT)
    $invSand = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 2478000, // 3.5 Brass * Rs 6000 = 21000 + 18% = 24780 Rs
        'lines' => [[
            'product_id' => $sandProdId,
            'variant_id' => null,
            'product_name' => 'Coarse River Sand',
            'quantity' => 3.5, // 3.5 Brass
            'unit' => 'BRASS',
            'unit_id' => 'SYS_UNIT_BRASS',
            'conversion_factor' => 100.0, // 1 Brass = 100 CFT
            'quantity_base' => 350.0,
            'unit_price_paise' => 600000, // Rs 6000/Brass
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbSandAfter = DB::table('stock_balances')->where('id', $sandSbId)->value('quantity_on_hand');
    if (abs((float)$sbSandAfter - 650.0) > 0.001) {
        throw new \Exception("Sand stock deduction failed: SB={$sbSandAfter}");
    }
    echo "    >>> PASS: Sand 3.5 Brass sold (350 CFT base), stock updated 1000 CFT -> 650 CFT.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 5: BRICKS INDUSTRY (1000s -> Nos conversion)
    // -------------------------------------------------------------
    echo "\n[TEST 5: BRICKS] Shared Stock Conversion (1000s -> Nos)...\n";
    $brickProdId = 'CPM-RED-CLAY-BRICKS';
    $brickSbId = 'SB-BRICK-' . strtoupper(Str::random(6));

    // Base stock: 10,000 Nos
    DB::table('stock_balances')->insert([
        'id' => $brickSbId,
        'document_path' => "stock_balances/{$brickSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $brickProdId,
        'variant_id' => $brickProdId,
        'quantity_on_hand' => 10000.0, // Nos
        'inventory_behaviour' => 'SHARED_STOCK',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 10000000, 'productId' => $brickProdId, 'variantId' => $brickProdId]]),
    ]);

    // Sell 2.5 (2500 Nos)
    $invBrick = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 2655000, // 2.5 * 9000 = 22500 + 18% = 26550 Rs
        'lines' => [[
            'product_id' => $brickProdId,
            'variant_id' => null,
            'product_name' => 'First Class Red Clay Bricks',
            'quantity' => 2.0, // 2 Thousand
            'unit' => '1000 PCS',
            'unit_id' => 'SYS_UNIT_THOUSAND_NOS',
            'conversion_factor' => 1000.0,
            'quantity_base' => 2000.0,
            'unit_price_paise' => 900000, // Rs 9,000/thousand
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbBrickAfter = DB::table('stock_balances')->where('id', $brickSbId)->value('quantity_on_hand');
    if (abs((float)$sbBrickAfter - 8000.0) > 0.001) {
        throw new \Exception("Bricks stock deduction failed: SB={$sbBrickAfter}");
    }
    echo "    >>> PASS: Bricks 2.0 Thousand sold (2000 Nos base), stock updated 10,000 -> 8,000 Nos.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 6: HARDWARE & FASTENERS (Box -> Pieces conversion)
    // -------------------------------------------------------------
    echo "\n[TEST 6: HARDWARE] Shared Stock Conversion (Box -> Pieces)...\n";
    $hwProdId = 'CPM-HEX-BOLTS-M10';
    $hwSbId = 'SB-HW-' . strtoupper(Str::random(6));

    // Base stock: 500 Pieces
    DB::table('stock_balances')->insert([
        'id' => $hwSbId,
        'document_path' => "stock_balances/{$hwSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $hwProdId,
        'variant_id' => $hwProdId,
        'quantity_on_hand' => 500.0, // Pieces
        'inventory_behaviour' => 'SHARED_STOCK',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 500000, 'productId' => $hwProdId, 'variantId' => $hwProdId]]),
    ]);

    // Sell 2 Boxes (conversion_factor = 50 Pieces/box, baseQty = 100 Pieces)
    $invHw = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 118000, // 2 boxes * Rs 500 = 1000 + 18% = 1180 Rs
        'lines' => [[
            'product_id' => $hwProdId,
            'variant_id' => null,
            'product_name' => 'MS Hex Bolt M10 x 50mm',
            'quantity' => 2.0, // 2 Boxes
            'unit' => 'BOX',
            'unit_id' => 'SYS_UNIT_BOX',
            'conversion_factor' => 50.0,
            'quantity_base' => 100.0,
            'unit_price_paise' => 50000, // Rs 500/box
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => true,
        ]],
    ]);

    $sbHwAfter = DB::table('stock_balances')->where('id', $hwSbId)->value('quantity_on_hand');
    if (abs((float)$sbHwAfter - 400.0) > 0.001) {
        throw new \Exception("Hardware stock deduction failed: SB={$sbHwAfter}");
    }
    echo "    >>> PASS: Hardware 2 Boxes sold (100 Pieces base), stock updated 500 -> 400 Pieces.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 7: GROCERY & FMCG (Fractional loose quantity)
    // -------------------------------------------------------------
    echo "\n[TEST 7: GROCERY] Fractional Quantity Sale (5.5 KG loose)...\n";
    $riceProdId = 'CPM-BASMATI-RICE';
    $riceSbId = 'SB-RICE-' . strtoupper(Str::random(6));

    // Base stock: 100 KG
    DB::table('stock_balances')->insert([
        'id' => $riceSbId,
        'document_path' => "stock_balances/{$riceSbId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $riceProdId,
        'variant_id' => $riceProdId,
        'quantity_on_hand' => 100.0, // KG
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 100000, 'productId' => $riceProdId, 'variantId' => $riceProdId]]),
    ]);

    // Sell 5.5 KG loose
    $invRice = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 66000, // 5.5 KG * Rs 120 = 660 Rs (0% GST on loose foodgrain)
        'lines' => [[
            'product_id' => $riceProdId,
            'variant_id' => null,
            'product_name' => 'Royal Daawat Basmati Rice',
            'quantity' => 5.5,
            'unit' => 'KG',
            'unit_id' => 'SYS_UNIT_KG',
            'conversion_factor' => 1.0,
            'unit_price_paise' => 12000, // Rs 120/KG
            'gst_rate_bps' => 0,
            'price_includes_tax' => true,
            'track_stock' => true,
        ]],
    ]);

    $sbRiceAfter = DB::table('stock_balances')->where('id', $riceSbId)->value('quantity_on_hand');
    if (abs((float)$sbRiceAfter - 94.5) > 0.001) {
        throw new \Exception("Grocery stock deduction failed: SB={$sbRiceAfter}");
    }
    echo "    >>> PASS: Grocery 5.5 KG loose sold, stock updated 100.0 KG -> 94.5 KG.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 8: SALON INDUSTRY (Multi-Product BOM Recipe Consumption)
    // -------------------------------------------------------------
    echo "\n[TEST 8: SALON] Service Recipe BOM Consumption (Keratin Spa)...\n";
    $salonServiceId = 'SRV-KERATIN-SPA';
    $salonRecipeId = 'RECIPE-SALON-E2E';

    $ingShampoo = 'ING-SPA-SHAMPOO';
    $ingSerum = 'ING-SPA-SERUM';

    $sbShampId = 'SB-SHAMP-' . strtoupper(Str::random(6));
    DB::table('stock_balances')->insert([
        'id' => $sbShampId,
        'document_path' => "stock_balances/{$sbShampId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $ingShampoo,
        'variant_id' => $ingShampoo,
        'quantity_on_hand' => 2000.0, // 2000 ML
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 2000000, 'productId' => $ingShampoo, 'variantId' => $ingShampoo]]),
    ]);

    $sbSerumId = 'SB-SERUM-' . strtoupper(Str::random(6));
    DB::table('stock_balances')->insert([
        'id' => $sbSerumId,
        'document_path' => "stock_balances/{$sbSerumId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $ingSerum,
        'variant_id' => $ingSerum,
        'quantity_on_hand' => 1000.0, // 1000 ML
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 1000000, 'productId' => $ingSerum, 'variantId' => $ingSerum]]),
    ]);

    DB::table('service_recipes')->insert([
        'id' => $salonRecipeId,
        'business_id' => $businessId,
        'service_product_id' => $salonServiceId,
        'name' => 'Keratin Spa Treatment',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('service_recipe_items')->insert([
        ['id' => 'SRI-' . strtoupper(Str::random(8)), 'recipe_id' => $salonRecipeId, 'consumed_product_id' => $ingShampoo, 'consumed_variant_id' => $ingShampoo, 'consumed_quantity' => 60.0, 'unit_id' => 'SYS_UNIT_ML', 'conversion_factor' => 1.0, 'base_quantity' => 60.0, 'status' => 'ACTIVE', 'is_deleted' => 0, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 'SRI-' . strtoupper(Str::random(8)), 'recipe_id' => $salonRecipeId, 'consumed_product_id' => $ingSerum, 'consumed_variant_id' => $ingSerum, 'consumed_quantity' => 25.0, 'unit_id' => 'SYS_UNIT_ML', 'conversion_factor' => 1.0, 'base_quantity' => 25.0, 'status' => 'ACTIVE', 'is_deleted' => 0, 'created_at' => now(), 'updated_at' => now()],
    ]);

    // Sell 3 Keratin Spa treatments
    $invSalon = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 708000, // 3 * 2000 = 6000 + 18% = 7080 Rs
        'lines' => [[
            'product_id' => $salonServiceId,
            'variant_id' => null,
            'product_name' => 'Keratin Spa Treatment',
            'quantity' => 3.0,
            'unit' => 'SERVICE',
            'unit_id' => 'SYS_UNIT_SERVICE',
            'conversion_factor' => 1.0,
            'unit_price_paise' => 200000,
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => false,
        ]],
    ]);

    // Expected consumption: 3 * 60ml = 180ml shampoo -> 2000 - 180 = 1820 ML
    // 3 * 25ml = 75ml serum -> 1000 - 75 = 925 ML
    $sbShampAfter = DB::table('stock_balances')->where('id', $sbShampId)->value('quantity_on_hand');
    $sbSerumAfter = DB::table('stock_balances')->where('id', $sbSerumId)->value('quantity_on_hand');
    if (abs((float)$sbShampAfter - 1820.0) > 0.001 || abs((float)$sbSerumAfter - 925.0) > 0.001) {
        throw new \Exception("Salon BOM consumption failed: Shampoo={$sbShampAfter}, Serum={$sbSerumAfter}");
    }
    echo "    >>> PASS: 3 Salon Services sold. Shampoo 2000 ML -> 1820 ML, Serum 1000 ML -> 925 ML.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 9: HOTEL INDUSTRY (Room Amenities Recipe Consumption)
    // -------------------------------------------------------------
    echo "\n[TEST 9: HOTEL] Hotel Room Night Amenities Consumption...\n";
    $hotelServiceId = 'SRV-ROOM-STAY-DELUXE';
    $hotelRecipeId = 'RECIPE-HOTEL-E2E';
    $ingWater = 'ING-MINERAL-WATER';

    $sbWaterId = 'SB-WATER-' . strtoupper(Str::random(6));
    DB::table('stock_balances')->insert([
        'id' => $sbWaterId,
        'document_path' => "stock_balances/{$sbWaterId}",
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'product_id' => $ingWater,
        'variant_id' => $ingWater,
        'quantity_on_hand' => 500.0, // 500 Bottles
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        'payload' => json_encode(['fields' => ['currentStock' => 500000, 'productId' => $ingWater, 'variantId' => $ingWater]]),
    ]);

    DB::table('service_recipes')->insert([
        'id' => $hotelRecipeId,
        'business_id' => $businessId,
        'service_product_id' => $hotelServiceId,
        'name' => 'Deluxe Room Stay Night',
        'status' => 'ACTIVE',
        'is_deleted' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('service_recipe_items')->insert([
        ['id' => 'SRI-' . strtoupper(Str::random(8)), 'recipe_id' => $hotelRecipeId, 'consumed_product_id' => $ingWater, 'consumed_variant_id' => $ingWater, 'consumed_quantity' => 2.0, 'unit_id' => 'SYS_UNIT_BOTTLE', 'conversion_factor' => 1.0, 'base_quantity' => 2.0, 'status' => 'ACTIVE', 'is_deleted' => 0, 'created_at' => now(), 'updated_at' => now()],
    ]);

    // Sell 4 Room Nights
    $invHotel = $invoiceSvc->finalizeInvoice([
        'business_id' => $businessId,
        'outlet_id' => $outletId,
        'user_id' => $user->id,
        'invoice_type' => 'RETAIL',
        'cash_paise' => 1416000, // 4 * 3000 = 12000 + 18% = 14160 Rs
        'lines' => [[
            'product_id' => $hotelServiceId,
            'variant_id' => null,
            'product_name' => 'Deluxe Room Stay (Night)',
            'quantity' => 4.0,
            'unit' => 'NIGHT',
            'unit_id' => 'SYS_UNIT_NIGHT',
            'conversion_factor' => 1.0,
            'unit_price_paise' => 300000,
            'gst_rate_bps' => 1800,
            'price_includes_tax' => false,
            'track_stock' => false,
        ]],
    ]);

    // Expected: 4 nights * 2 bottles = 8 bottles consumed -> 500 - 8 = 492 Bottles
    $sbWaterAfter = DB::table('stock_balances')->where('id', $sbWaterId)->value('quantity_on_hand');
    if (abs((float)$sbWaterAfter - 492.0) > 0.001) {
        throw new \Exception("Hotel amenities consumption failed: Water={$sbWaterAfter}");
    }
    echo "    >>> PASS: 4 Room Nights sold. Complimentary water bottles updated 500 -> 492 Bottles.\n";
    $passCount++;

    // -------------------------------------------------------------
    // TEST 10: NON-DESTRUCTIVE CATALOGUE PRESERVATION INVARIANTS
    // -------------------------------------------------------------
    echo "\n[TEST 10: DATA INTEGRITY] Non-Destructive Catalogue Invariants...\n";

    $cpmCount = DB::table('central_product_master_verified')->count();
    $varCount = DB::table('central_product_variants')->count();
    $unitCount = DB::table('units')->count();
    $convCount = DB::table('unit_conversions')->count();

    echo "    Central Products Count: {$cpmCount} (Expected: 1,305)\n";
    echo "    Product Variants Count: {$varCount} (Expected: 2,282)\n";
    echo "    Units Count: {$unitCount} (Expected: 31)\n";
    echo "    Unit Conversions Count: {$convCount} (Expected: 8)\n";

    if ($cpmCount !== 1305 || $varCount !== 2282 || $unitCount !== 31 || $convCount !== 8) {
        throw new \Exception("Core master data preservation invariant failed!");
    }
    echo "    >>> PASS: 100% Core Catalogue Master Invariants Intact.\n";
    $passCount++;

    echo "\n========================================================================\n";
    echo ">>> ALL {$passCount}/10 MULTI-INDUSTRY E2E TESTS PASSED SUCCESSFULLY! <<<\n";
    echo "========================================================================\n";

} catch (\Throwable $e) {
    echo "\n>>> [FAIL] STAGE 9 FAILED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
} finally {
    DB::rollBack();
    echo ">>> Staging database rolled back cleanly. <<<\n";
}
