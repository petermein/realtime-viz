<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Add new UUID primary key column
            $table->binary('uuid_id', 16)->after('id');
        });

        // Generate UUIDs for existing records
        $tenants = DB::table('tenants')->get();
        foreach ($tenants as $tenant) {
            $uuid = \Ramsey\Uuid\Uuid::uuid7();
            DB::table('tenants')
                ->where('id', $tenant->id)
                ->update(['uuid_id' => $uuid->getBytes()]);
        }

        // Drop foreign key constraints that reference this table
        Schema::table('streams', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
        });

        // Update streams table to use binary UUID for tenant_id
        Schema::table('streams', function (Blueprint $table) {
            $table->binary('tenant_id_binary', 16)->after('tenant_id');
        });

        DB::statement('UPDATE streams SET tenant_id_binary = (SELECT uuid_id FROM tenants WHERE tenants.id = streams.tenant_id)');

        // Drop old columns and rename new ones
        Schema::table('streams', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
            $table->renameColumn('tenant_id_binary', 'tenant_id');
        });

        // Drop old primary key and set new one
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropPrimary(['id']);
            $table->dropColumn('id');
            $table->renameColumn('uuid_id', 'id');
            $table->primary('id');
        });

        // Recreate foreign key constraint
        Schema::table('streams', function (Blueprint $table) {
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // This is complex to reverse, so we'll just drop and recreate
            // In production, you'd want a more careful approach
            throw new \Exception('This migration cannot be reversed safely. Please restore from backup.');
        });
    }
};
