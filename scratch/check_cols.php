<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$units = DB::table('units')->get(['id', 'symbol', 'allow_fractional']);
foreach ($units as $u) {
    echo "{$u->id} => {$u->symbol} (frac: {$u->allow_fractional})\n";
}
