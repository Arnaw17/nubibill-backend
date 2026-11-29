<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MasterDataAuditService
{
    /**
     * Log a master data management action.
     *
     * @param string $module e.g. 'business_types', 'outlet_types', 'categories', 'subcategories', 'brands'
     * @param string $recordId
     * @param string $action CREATE, UPDATE, ACTIVATE, DEACTIVATE, DELETE
     * @param array|null $previousValues
     * @param array|null $updatedValues
     * @return AuditLog
     */
    public function log(
        string $module,
        string $recordId,
        string $action,
        ?array $previousValues = null,
        ?array $updatedValues = null
    ): AuditLog {
        $user = Auth::user();
        $adminId = $user ? (string) $user->id : 'SUPER_ADMIN';
        $logId = 'AUDIT-' . strtoupper(Str::random(16));
        $now = now();

        $payload = [
            'fields' => [
                'id' => $logId,
                'superAdminId' => $adminId,
                'superAdminName' => $user->name ?? 'Super Admin',
                'superAdminEmail' => $user->email ?? 'admin@nubibilling.com',
                'module' => $module,
                'recordId' => $recordId,
                'action' => strtoupper($action),
                'previousValues' => $previousValues,
                'updatedValues' => $updatedValues,
                'timestamp' => $now->toIso8601String(),
            ],
            '_documentId' => $logId,
            '_documentPath' => "audit_logs/$logId",
            '_createTime' => [
                '__type__' => 'timestamp',
                'value' => $now->toIso8601String(),
            ],
            '_updateTime' => [
                '__type__' => 'timestamp',
                'value' => $now->toIso8601String(),
            ],
        ];

        return AuditLog::create([
            'id' => $logId,
            'super_admin_id' => $adminId,
            'module' => $module,
            'record_id' => $recordId,
            'action' => strtoupper($action),
            'previous_values' => $previousValues,
            'updated_values' => $updatedValues,
            'status' => 'ACTIVE',
            'is_deleted' => false,
            'payload' => $payload,
            'document_path' => "audit_logs/$logId",
        ]);
    }
}
