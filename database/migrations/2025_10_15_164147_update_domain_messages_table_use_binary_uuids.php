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
        Schema::table('domain_messages', function (Blueprint $table) {
            // Convert UUID string fields to binary(16) for better performance
            $table->binary('event_id_binary', 16)->after('event_id');
            $table->binary('aggregate_root_id_binary', 16)->after('aggregate_root_id');
        });

        // Copy data from string fields to binary fields
        DB::statement('UPDATE domain_messages SET event_id_binary = decode(replace(event_id, \'-\', \'\'), \'hex\')');
        DB::statement('UPDATE domain_messages SET aggregate_root_id_binary = decode(replace(aggregate_root_id, \'-\', \'\'), \'hex\')');

        Schema::table('domain_messages', function (Blueprint $table) {
            // Drop old string columns
            $table->dropColumn(['event_id', 'aggregate_root_id']);

            // Rename binary columns to original names
            $table->renameColumn('event_id_binary', 'event_id');
            $table->renameColumn('aggregate_root_id_binary', 'aggregate_root_id');

            // Recreate indexes
            $table->unique(['event_id']);
            // Only create aggregate_root_id index if it doesn't exist
            if (! Schema::hasIndex('domain_messages', 'domain_messages_aggregate_root_id_aggregate_root_version_index')) {
                $table->index(['aggregate_root_id', 'aggregate_root_version']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('domain_messages', function (Blueprint $table) {
            // Convert binary fields back to string fields
            $table->string('event_id_string', 36)->after('event_id');
            $table->string('aggregate_root_id_string', 36)->after('aggregate_root_id');

            // Copy data from binary fields to string fields
            DB::statement('UPDATE domain_messages SET event_id_string = array_to_string(ARRAY[
                substring(encode(event_id, \'hex\'), 1, 8),
                substring(encode(event_id, \'hex\'), 9, 4),
                substring(encode(event_id, \'hex\'), 13, 4),
                substring(encode(event_id, \'hex\'), 17, 4),
                substring(encode(event_id, \'hex\'), 21, 12)
            ], \'-\')');
            DB::statement('UPDATE domain_messages SET aggregate_root_id_string = array_to_string(ARRAY[
                substring(encode(aggregate_root_id, \'hex\'), 1, 8),
                substring(encode(aggregate_root_id, \'hex\'), 9, 4),
                substring(encode(aggregate_root_id, \'hex\'), 13, 4),
                substring(encode(aggregate_root_id, \'hex\'), 17, 4),
                substring(encode(aggregate_root_id, \'hex\'), 21, 12)
            ], \'-\')');

            // Drop old binary columns
            $table->dropColumn(['event_id', 'aggregate_root_id']);

            // Rename string columns to original names
            $table->renameColumn('event_id_string', 'event_id');
            $table->renameColumn('aggregate_root_id_string', 'aggregate_root_id');

            // Recreate indexes
            $table->unique(['event_id']);
            $table->index(['aggregate_root_id', 'aggregate_root_version']);
        });
    }
};
