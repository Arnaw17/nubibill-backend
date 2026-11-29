<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;

$user = User::where('role', 'SUPER_ADMIN')->orWhere('role', 'admin')->first();
if (!$user) {
    echo "No super admin found!\n";
    exit(1);
}

echo "Found User: {$user->email} (ID: {$user->id}, Role: {$user->role})\n";

// Let's authenticate this user and test calling SuperAdminMasterDataController::overview()
\Illuminate\Support\Facades\Auth::login($user);

$controller = $app->make(\App\Http\Controllers\Api\V1\SuperAdminMasterDataController::class);

try {
    $response = $controller->overview();
    echo "Status Code: " . $response->getStatusCode() . "\n";
    echo "Response JSON: " . $response->getContent() . "\n";
} catch (\Throwable $e) {
    echo "EXCEPTION: " . get_class($e) . ": " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
