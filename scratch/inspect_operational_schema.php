<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$tables = [
    'purchase_bills',
    'purchase_bill_items',
    'inventory_batches',
    'stock_movements',
    'products',
    'outlet_products',
    'invoices',
    'invoice_items',
    'purchase_returns',
    'purchase_return_items',
    'sales_returns',
    'sales_return_items',
    'suppliers',
    'central_product_variants',
    'category_specification_templates',
    'unit_conversions'
];

foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        echo "========================================\n";
        echo "TABLE: $t (" . DB::table($t)->count() . " rows)\n";
        echo "========================================\n";
        $columns = DB::select("SHOW FULL COLUMNS FROM `$t`");
        foreach ($columns as $col) {
            echo sprintf("  %-30s %-20s %-10s %s\n", 
                $col->Field, 
                $col->Type, 
                $col->Null === 'YES' ? 'NULL' : 'NOT NULL',
                $col->Default !== null ? "DEFAULT: {$col->Default}" : ""
            );
        }
        echo "\n";
    } else {
        echo "TABLE NOT FOUND: $t\n\n";
    }
}
