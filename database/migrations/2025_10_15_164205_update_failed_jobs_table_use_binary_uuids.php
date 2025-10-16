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
        Schema::table('failed_jobs', function (Blueprint $table) {
            // Convert UUID string field to binary(16) for better performance
            $table->binary('uuid_binary', 16)->after('uuid');
        });

        // Copy data from string field to binary field
        DB::statement('UPDATE failed_jobs SET uuid_binary = decode(replace(uuid, \'-\', \'\'), \'hex\')');

        Schema::table('failed_jobs', function (Blueprint $table) {
            // Drop old string column
            $table->dropColumn('uuid');

            // Rename binary column to original name
            $table->renameColumn('uuid_binary', 'uuid');

            // Recreate unique index
            $table->unique('uuid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('failed_jobs', function (Blueprint $table) {
            // Convert binary field back to string field
            $table->string('uuid_string', 36)->after('uuid');

            // Copy data from binary field to string field
            DB::statement('UPDATE failed_jobs SET uuid_string = array_to_string(ARRAY[
                substring(encode(uuid, \'hex\'), 1, 8),
                substring(encode(uuid, \'hex\'), 9, 4),
                substring(encode(uuid, \'hex\'), 13, 4),
                substring(encode(uuid, \'hex\'), 17, 4),
                substring(encode(uuid, \'hex\'), 21, 12)
            ], \'-\')');

            // Drop old binary column
            $table->dropColumn('uuid');

            // Rename string column to original name
            $table->renameColumn('uuid_string', 'uuid');

            // Recreate unique index
            $table->unique('uuid');
        });
    }
};
