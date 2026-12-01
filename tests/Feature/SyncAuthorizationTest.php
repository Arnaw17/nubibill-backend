<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\SyncController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SyncAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('businesses', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('business_id')->nullable();
            $table->string('owner_uid')->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->text('payload')->nullable();
        });
        DB::table('businesses')->insert([
            ['id' => 'BUS-1', 'business_id' => 'BUS-1', 'owner_uid' => 'OWNER-1', 'is_deleted' => 0],
            ['id' => 'BUS-2', 'business_id' => 'BUS-2', 'owner_uid' => 'OWNER-2', 'is_deleted' => 0],
        ]);
        Schema::create('users', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('business_id')->nullable();
            $table->string('role')->default('OWNER');
            $table->string('status')->default('ACTIVE');
            $table->boolean('is_deleted')->default(false);
            $table->json('payload')->nullable();
            $table->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 'OWNER-1', 'business_id' => 'BUS-1', 'role' => 'OWNER', 'status' => 'ACTIVE', 'is_deleted' => 0],
            ['id' => 'OWNER-2', 'business_id' => 'BUS-2', 'role' => 'OWNER', 'status' => 'ACTIVE', 'is_deleted' => 0],
        ]);

        Schema::create('outlets', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('business_id');
            $table->string('outlet_id')->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->text('payload')->nullable();
        });
        DB::table('outlets')->insert([
            ['id' => 'OUT-1', 'business_id' => 'BUS-1', 'outlet_id' => 'OUT-1', 'is_deleted' => 0],
            ['id' => 'OUT-2', 'business_id' => 'BUS-2', 'outlet_id' => 'OUT-2', 'is_deleted' => 0],
        ]);

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('business_id')->nullable();
            $table->string('scope_type')->default('SYSTEM');
            $table->string('category_id')->nullable();
            $table->string('status')->default('ACTIVE');
            $table->boolean('is_deleted')->default(false);
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function test_sync_endpoints_reject_unauthenticated_requests(): void
    {
        $this->postJson('/api/v1/sync/delta', ['business_id' => 'BUS-1'])->assertUnauthorized();
        $this->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => ['from' => [['collectionId' => 'product_categories']]],
        ])->assertUnauthorized();
    }

    public function test_authorized_business_can_read_and_sync_its_business_records(): void
    {
        $this->insertCategory('CAT-1', 'BUS-1', 'BUSINESS', 'ACTIVE', false);

        $this->asOwner()->postJson('/api/v1/sync/delta', ['business_id' => 'BUS-1'])
            ->assertOk();
        $response = $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => $this->syncQuery('businessId', 'BUS-1'),
        ])->assertOk();

        $this->assertSame('CAT-1', basename($response->json('0.document.name')));
    }

    public function test_business_query_filter_cannot_request_another_business(): void
    {
        $this->insertCategory('CAT-OTHER', 'BUS-2', 'BUSINESS', 'ACTIVE', false);

        $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => $this->syncQuery('businessId', 'BUS-2'),
        ])->assertForbidden();
    }

    public function test_system_catalogue_remains_available_without_returning_other_business_rows(): void
    {
        $this->insertCategory('CAT-SYSTEM', null, 'SYSTEM', 'ACTIVE', false);
        $this->insertCategory('CAT-OTHER', 'BUS-2', 'BUSINESS', 'ACTIVE', false);

        $response = $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => $this->syncQuery('scopeType', 'SYSTEM'),
        ])->assertOk();

        $this->assertSame(['CAT-SYSTEM'], array_map(
            fn (array $item): string => basename($item['document']['name']),
            array_values(array_filter($response->json(), fn (array $item): bool => isset($item['document']))),
        ));
    }

    public function test_unfiltered_query_is_limited_to_system_and_authorized_business_rows(): void
    {
        $this->insertCategory('CAT-SYSTEM', null, 'SYSTEM', 'ACTIVE', false);
        $this->insertCategory('CAT-OWN', 'BUS-1', 'BUSINESS', 'ACTIVE', false);
        $this->insertCategory('CAT-OTHER', 'BUS-2', 'BUSINESS', 'ACTIVE', false);

        $response = $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => ['from' => [['collectionId' => 'product_categories']]],
        ])->assertOk();

        $ids = array_map(
            fn (array $item): string => basename($item['document']['name']),
            array_values(array_filter($response->json(), fn (array $item): bool => isset($item['document']))),
        );
        sort($ids);
        $this->assertSame(['CAT-OWN', 'CAT-SYSTEM'], $ids);
    }

    public function test_get_document_rejects_another_business_record(): void
    {
        $this->insertCategory('CAT-OTHER', 'BUS-2', 'BUSINESS', 'ACTIVE', false);

        $this->asOwner()->getJson('/api/v1/sync/documents/product_categories/CAT-OTHER')
            ->assertForbidden();
    }

    public function test_user_specific_queries_and_document_reads_are_limited_to_the_authenticated_user(): void
    {
        $response = $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => ['from' => [['collectionId' => 'users']]],
        ])->assertOk();
        $this->assertSame(['OWNER-1'], array_map(
            fn (array $item): string => basename($item['document']['name']),
            array_values(array_filter($response->json(), fn (array $item): bool => isset($item['document']))),
        ));

        $this->asOwner()->getJson('/api/v1/sync/documents/users/OWNER-2')
            ->assertForbidden();
    }

    public function test_user_sync_cannot_change_its_own_role(): void
    {
        $this->asOwner()->postJson('/api/v1/sync/commit', [
            'writes' => [[
                'update' => [
                    'name' => 'projects/nubibilling-local/databases/(default)/documents/users/OWNER-1',
                    'fields' => SyncController::encodeFields([
                        'uid' => 'OWNER-1',
                        'role' => 'ADMIN',
                    ]),
                ],
            ]],
        ])->assertForbidden();
    }

    public function test_user_sync_cannot_self_assign_another_business(): void
    {
        $this->asOwner()->postJson('/api/v1/sync/commit', [
            'writes' => [[
                'update' => [
                    'name' => 'projects/nubibilling-local/databases/(default)/documents/users/OWNER-1',
                    'fields' => SyncController::encodeFields([
                        'uid' => 'OWNER-1',
                        'businessId' => 'BUS-2',
                    ]),
                ],
            ]],
        ])->assertForbidden();
    }

    public function test_outlet_filter_must_belong_to_the_authorized_business(): void
    {
        $this->asOwner()->postJson('/api/v1/sync/delta', [
            'business_id' => 'BUS-1',
            'outlet_id' => 'OUT-2',
        ])->assertForbidden();
    }

    public function test_authorized_catalogue_query_includes_a_tombstone_with_stable_id_and_time(): void
    {
        $this->insertCategory('CAT-DELETED', 'BUS-1', 'BUSINESS', 'INACTIVE', true);

        $response = $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => $this->syncQuery('businessId', 'BUS-1'),
        ])->assertOk();

        $fields = $response->json('0.document.fields');
        $this->assertSame('CAT-DELETED', basename($response->json('0.document.name')));
        $this->assertTrue($fields['isDeleted']['booleanValue']);
        $this->assertArrayHasKey('deletedAt', $fields);
    }

    public function test_structured_query_field_path_rejects_sql_expression_input(): void
    {
        $this->asOwner()->postJson('/api/v1/sync/documents:runQuery', [
            'structuredQuery' => [
                'from' => [['collectionId' => 'product_categories']],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => "status' OR 1=1 --"],
                        'op' => 'EQUAL',
                        'value' => ['stringValue' => 'ACTIVE'],
                    ],
                ],
            ],
        ])->assertUnprocessable();
    }

    public function test_business_write_rejects_a_client_supplied_foreign_business_id(): void
    {
        $this->asOwner()->postJson('/api/v1/sync/commit', [
            'writes' => [[
                'update' => [
                    'name' => 'projects/nubibilling-local/databases/(default)/documents/product_categories/CAT-OTHER',
                    'fields' => SyncController::encodeFields([
                        'businessId' => 'BUS-2',
                        'scopeType' => 'BUSINESS',
                        'status' => 'ACTIVE',
                    ]),
                ],
            ]],
        ])->assertForbidden();

        $this->assertDatabaseMissing('product_categories', ['id' => 'CAT-OTHER']);
    }

    public function test_authorized_catalogue_tombstone_contains_stable_id_and_deletion_time(): void
    {
        $this->insertCategory('CAT-DELETED', 'BUS-1', 'BUSINESS', 'DELETED', true);

        $response = $this->asOwner()->postJson('/api/v1/sync/delta', [
            'business_id' => 'BUS-1',
            'since' => '2026-11-30T00:00:00+05:30',
        ])->assertOk();

        $this->assertSame(['CAT-DELETED'], $response->json('deleted.product_categories'));
        $this->assertSame('CAT-DELETED', $response->json('tombstones.product_categories.0.id'));
        $this->assertSame('BUS-1', $response->json('tombstones.product_categories.0.businessId'));
        $this->assertNotEmpty($response->json('tombstones.product_categories.0.deletedAt'));
    }

    public function test_unauthorized_business_tombstones_are_not_returned(): void
    {
        $this->insertCategory('CAT-DELETED-2', 'BUS-2', 'BUSINESS', 'DELETED', true);

        $this->asOwner()->postJson('/api/v1/sync/delta', [
            'business_id' => 'BUS-2',
            'since' => '2026-11-30T00:00:00+05:30',
        ])->assertForbidden();
    }

    public function test_repeated_tombstone_sync_is_idempotent(): void
    {
        $this->insertCategory('CAT-REPEAT', 'BUS-1', 'BUSINESS', 'DELETED', true);
        $payload = ['business_id' => 'BUS-1', 'since' => '2026-11-30T00:00:00+05:30'];

        $first = $this->asOwner()->postJson('/api/v1/sync/delta', $payload)->assertOk();
        $second = $this->asOwner()->postJson('/api/v1/sync/delta', $payload)->assertOk();

        $this->assertSame($first->json('deleted'), $second->json('deleted'));
        $this->assertSame($first->json('tombstones'), $second->json('tombstones'));
    }

    private function asOwner(): static
    {
        $user = new User;
        $user->forceFill([
            'id' => 'OWNER-1',
            'role' => 'OWNER',
            'status' => 'ACTIVE',
            'business_id' => 'BUS-1',
        ]);

        return $this->actingAs($user, 'sanctum');
    }

    private function syncQuery(string $field, string $value): array
    {
        return [
            'from' => [['collectionId' => 'product_categories']],
            'where' => [
                'fieldFilter' => [
                    'field' => ['fieldPath' => $field],
                    'op' => 'EQUAL',
                    'value' => ['stringValue' => $value],
                ],
            ],
        ];
    }

    private function insertCategory(string $id, ?string $businessId, string $scope, string $status, bool $deleted): void
    {
        DB::table('product_categories')->insert([
            'id' => $id,
            'business_id' => $businessId,
            'scope_type' => $scope,
            'category_id' => null,
            'status' => $status,
            'is_deleted' => $deleted,
            'payload' => json_encode(['fields' => [
                'businessId' => $businessId,
                'scopeType' => $scope,
                'status' => $status,
                'isDeleted' => $deleted,
            ]]),
            'created_at' => '2026-11-30 08:00:00',
            'updated_at' => '2026-11-30 10:00:00',
        ]);
    }
}
