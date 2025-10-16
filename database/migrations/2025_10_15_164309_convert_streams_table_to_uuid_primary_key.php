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
        Schema::table('streams', function (Blueprint $table) {
            // Add new UUID primary key column
            $table->binary('uuid_id', 16)->after('id');
        });

        // Generate UUIDs for existing records
        $streams = DB::table('streams')->get();
        foreach ($streams as $stream) {
            $uuid = \Ramsey\Uuid\Uuid::uuid7();
            DB::table('streams')
                ->where('id', $stream->id)
                ->update(['uuid_id' => $uuid->getBytes()]);
        }

        // Update related tables to use binary UUID for stream_id
        $relatedTables = ['stream_visuals', 'stream_events', 'stream_stats', 'projections_stream_events', 'projections_stream_stats'];
        foreach ($relatedTables as $tableName) {
            if (Schema::hasTable($tableName)) {
                // First, drop the foreign key constraint
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['stream_id']);
                });

                // Add binary column
                Schema::table($tableName, function (Blueprint $table) {
                    $table->binary('stream_id_binary', 16)->after('stream_id');
                });

                // Copy data
                DB::statement("UPDATE {$tableName} SET stream_id_binary = (SELECT uuid_id FROM streams WHERE streams.id = {$tableName}.stream_id)");

                // Drop old column and rename new one
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('stream_id');
                    $table->renameColumn('stream_id_binary', 'stream_id');
                });
            }
        }

        // Drop old primary key and set new one
        Schema::table('streams', function (Blueprint $table) {
            $table->dropPrimary(['id']);
            $table->dropColumn('id');
            $table->renameColumn('uuid_id', 'id');
            $table->primary('id');
        });

        // Now recreate foreign key constraints
        foreach ($relatedTables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('stream_id')->references('id')->on('streams')->onDelete('cascade');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            // This is complex to reverse, so we'll just drop and recreate
            // In production, you'd want a more careful approach
            throw new \Exception('This migration cannot be reversed safely. Please restore from backup.');
        });
    }
};
