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

echo "=== PHASE 3 ROLLBACK SCRIPT ===\n";

// Tables to drop if created in Phase 3
$newTables = [
    'central_product_variants',
    'category_specification_templates',
    'unit_conversions'
];

foreach ($newTables as $table) {
    if (Schema::hasTable($table)) {
        Schema::dropIfExists($table);
        echo "Dropped table: $table\n";
    }
}

echo "Rollback of Phase 3 additive structures complete.\n";
