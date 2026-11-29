<?php

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
    $app = require_once __DIR__ . '/bootstrap/app.php';
} else {
    require_once __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
}

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$tables = [
    'central_product_master_verified',
    'units',
    'categories',
    'product_subcategories',
    'brands',
    'products',
    'outlet_products',
    'inventory_batches',
    'purchase_bill_items',
    'invoice_items'
];

$backupDir = __DIR__ . '/database/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$backupMeta = [
    'timestamp' => date('Y-m-d H:i:s'),
    'tables' => []
];

$sqlDump = "-- Phase 3 Pre-Migration Database Backup\n-- Timestamp: " . date('Y-m-d H:i:s') . "\n\n";

foreach ($tables as $table) {
    if (!Schema::hasTable($table)) continue;

    $count = DB::table($table)->count();
    $rows = DB::table($table)->get();
    
    $backupMeta['tables'][$table] = [
        'count' => $count,
        'sample_first_id' => $rows->first()->id ?? null
    ];

    $sqlDump .= "-- Table: $table ($count rows)\n";
    foreach ($rows as $row) {
        $arr = (array)$row;
        $cols = array_keys($arr);
        $escapedVals = array_map(function($val) {
            if ($val === null) return 'NULL';
            return "'" . addslashes((string)$val) . "'";
        }, array_values($arr));
        
        $sqlDump .= "INSERT INTO `$table` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $escapedVals) . ");\n";
    }
    $sqlDump .= "\n";
}

file_put_contents($backupDir . '/phase3_pre_migration_backup_20261129.json', json_encode($backupMeta, JSON_PRETTY_PRINT));
file_put_contents($backupDir . '/phase3_pre_migration_backup_20261129.sql', $sqlDump);

echo "SUCCESS: Backup completed successfully.\n";
echo json_encode($backupMeta, JSON_PRETTY_PRINT);
