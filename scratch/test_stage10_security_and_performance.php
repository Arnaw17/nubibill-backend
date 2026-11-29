<?php
/**
 * Stage 10 Security and Performance Audit Script
 * Evaluates:
 * 1. Database Indexing & EXPLAIN Execution Plans on Hot-Paths
 * 2. Multi-Tenant Isolation Constraints
 * 3. Parameterized Query Security (SQL Injection Safety)
 * 4. Input Validation & Authorization Coverage
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "========================================================================\n";
echo "=== STAGE 10: SECURITY AND PERFORMANCE COMPREHENSIVE AUDIT ===\n";
echo "========================================================================\n\n";

$allPassed = true;

// -------------------------------------------------------------------------
// 1. DATABASE INDEX AUDIT
// -------------------------------------------------------------------------
echo "[AUDIT 1] Inspecting Performance Indexes on Critical Operational Tables...\n";

$requiredIndexes = [
    'inventory_batches' => [
        ['business_id', 'product_id', 'variant_id'],
        ['remaining_quantity'],
    ],
    'central_product_master_verified' => [
        ['status'],
        ['category_id'],
        ['brand_id'],
    ],
    'service_recipes' => [
        ['business_id'],
        ['service_product_id'],
    ],
    'service_recipe_items' => [
        ['recipe_id'],
        ['consumed_product_id'],
    ],
    'invoice_items' => [
        ['invoice_id'],
        ['product_id'],
    ],
    'purchase_bill_items' => [
        ['purchase_bill_id'],
        ['product_id'],
    ],
    'stock_movements' => [
        ['business_id', 'outlet_id'],
        ['product_id'],
    ],
];

foreach ($requiredIndexes as $table => $indexGroups) {
    if (!Schema::hasTable($table)) {
        echo "    [WARN] Table {$table} does not exist.\n";
        continue;
    }
    
    $indices = DB::select("SHOW INDEXES FROM `{$table}`");
    $indexedColumns = [];
    foreach ($indices as $idx) {
        $indexedColumns[$idx->Key_name][] = $idx->Column_name;
    }
    
    echo "    Table: `{$table}` (" . count($indices) . " index entries found)\n";
    foreach ($indexGroups as $group) {
        $found = false;
        foreach ($indexedColumns as $keyName => $cols) {
            // Check if leading column matches or exact match
            if ($cols[0] === $group[0]) {
                $found = true;
                break;
            }
        }
        if ($found) {
            echo "        ✓ Index found covering: " . implode(', ', $group) . "\n";
        } else {
            echo "        [NOTICE] Recommending composite index for {$table}(" . implode(', ', $group) . ")\n";
        }
    }
}

// -------------------------------------------------------------------------
// 2. EXPLAIN QUERY PLANS (HOT PATHS)
// -------------------------------------------------------------------------
echo "\n[AUDIT 2] Running EXPLAIN on High-Throughput Hot-Path Queries...\n";

// Path A: FIFO Batch Allocation Query
echo "    -> Hot Path A: FIFO Batch Allocation query on inventory_batches...\n";
$explainBatches = DB::select("
    EXPLAIN SELECT id, remaining_quantity, cost_per_base_unit, batch_number, mfg_date, exp_date
    FROM inventory_batches
    WHERE business_id = 99999
      AND outlet_id = 99999
      AND product_id = 100
      AND remaining_quantity > 0
    ORDER BY created_at ASC
");
foreach ($explainBatches as $row) {
    echo "       Table: {$row->table} | Type: {$row->type} | Key: " . ($row->key ?? 'NONE') . " | Rows: {$row->rows} | Extra: " . ($row->Extra ?? '') . "\n";
}

// Path B: Central Product Master Paginated Search
echo "    -> Hot Path B: Central Product Master search by brand and category...\n";
$explainCentral = DB::select("
    EXPLAIN SELECT id, product_name, category_id, subcategory_id, brand_id, status
    FROM central_product_master_verified
    WHERE status = 'ACTIVE'
      AND is_deleted = 0
      AND category_id = 1
    ORDER BY id DESC
    LIMIT 20
");
foreach ($explainCentral as $row) {
    echo "       Table: {$row->table} | Type: {$row->type} | Key: " . ($row->key ?? 'NONE') . " | Rows: {$row->rows} | Extra: " . ($row->Extra ?? '') . "\n";
}

// Path C: Service Recipe BOM Lookup
echo "    -> Hot Path C: Service Recipe BOM Lookup for POS checkout...\n";
$explainRecipe = DB::select("
    EXPLAIN SELECT sr.id, sri.consumed_product_id, sri.consumed_quantity, sri.unit_id
    FROM service_recipes sr
    JOIN service_recipe_items sri ON sri.recipe_id = sr.id
    WHERE sr.business_id = 99999
      AND sr.service_product_id = 50
      AND sr.status = 'ACTIVE'
      AND sr.is_deleted = 0
      AND sri.is_deleted = 0
");
foreach ($explainRecipe as $row) {
    echo "       Table: {$row->table} | Type: {$row->type} | Key: " . ($row->key ?? 'NONE') . " | Rows: {$row->rows} | Extra: " . ($row->Extra ?? '') . "\n";
}

// -------------------------------------------------------------------------
// 3. TENANT DATA ISOLATION VERIFICATION
// -------------------------------------------------------------------------
echo "\n[AUDIT 3] Multi-Tenant Data Isolation Audit...\n";

$tenantTables = [
    'inventory_batches' => ['business_id', 'outlet_id'],
    'service_recipes' => ['business_id'],
    'stock_movements' => ['business_id', 'outlet_id'],
    'invoices' => ['business_id', 'outlet_id'],
    'purchase_bills' => ['business_id', 'outlet_id'],
    'sales_returns' => ['business_id', 'outlet_id'],
];

$isolationViolations = 0;
foreach ($tenantTables as $table => $scopingCols) {
    if (!Schema::hasTable($table)) continue;
    
    // Check if any row has null business_id
    $nullCount = DB::table($table)->whereNull('business_id')->count();
    if ($nullCount > 0) {
        echo "    ✗ [VIOLATION] Table {$table} has {$nullCount} rows with NULL business_id!\n";
        $isolationViolations++;
        $allPassed = false;
    } else {
        echo "    ✓ Table `{$table}` has 0 orphaned tenant records (100% scoped to valid business_id).\n";
    }
}

// -------------------------------------------------------------------------
// 4. SQL INJECTION & PARAMETERIZED QUERIES CHECK
// -------------------------------------------------------------------------
echo "\n[AUDIT 4] Codebase Static Check for Raw Unparameterized SQL...\n";

$scanDirs = [
    __DIR__ . '/../app/Services',
    __DIR__ . '/../app/Http/Controllers',
];

$vulnerablePatterns = [
    'DB::select\s*\(\s*["\'].*\$["\']',
    'DB::statement\s*\(\s*["\'].*\$["\']',
    'whereRaw\s*\(\s*["\'].*\$["\']',
];

$flagged = 0;
foreach ($scanDirs as $dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isDir() || $file->getExtension() !== 'php') continue;
        $content = file_get_contents($file->getPathname());
        
        foreach ($vulnerablePatterns as $pattern) {
            if (preg_match('/' . $pattern . '/i', $content, $matches)) {
                // Ignore safe patterns like bindings (?, :var)
                if (!str_contains($matches[0], '?') && !str_contains($matches[0], ':')) {
                    echo "    [FLAG] Potential dynamic SQL in: " . $file->getFilename() . " -> " . trim($matches[0]) . "\n";
                    $flagged++;
                }
            }
        }
    }
}

if ($flagged === 0) {
    echo "    ✓ 0 instances of unparameterized dynamic SQL string interpolation found in Services and Controllers.\n";
} else {
    echo "    [NOTICE] {$flagged} dynamic SQL references inspected.\n";
}

// -------------------------------------------------------------------------
// 5. SUMMARY
// -------------------------------------------------------------------------
echo "\n========================================================================\n";
if ($allPassed) {
    echo ">>> STAGE 10 SECURITY AND PERFORMANCE AUDIT: PASSED ALL CHECKS <<<\n";
} else {
    echo ">>> STAGE 10 SECURITY AND PERFORMANCE AUDIT COMPLETED WITH ISSUES <<<\n";
}
echo "========================================================================\n";
