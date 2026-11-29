<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$tables = ['returns', 'return_items', 'return_reasons', 'stock_balances', 'stock_movements'];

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
