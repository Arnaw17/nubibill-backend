<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$prod = DB::table('products')->first();
echo "PRODUCT:\n";
print_r($prod);

$pItem = DB::table('purchase_bill_items')->first();
echo "\nPURCHASE BILL ITEM:\n";
print_r($pItem);

$invItem = DB::table('invoice_items')->first();
echo "\nINVOICE ITEM:\n";
print_r($invItem);

$stockMov = DB::table('stock_movements')->first();
echo "\nSTOCK MOVEMENT:\n";
print_r($stockMov);
