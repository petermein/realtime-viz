<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('domain_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('event_id', 36);
            $table->string('event_type', 100);
            $table->string('aggregate_root_id', 36);
            $table->integer('aggregate_root_version');
            $table->json('payload');
            $table->json('metadata');
            $table->timestamp('recorded_at', 6);

            $table->unique(['event_id']);
            $table->index(['aggregate_root_id', 'aggregate_root_version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('domain_messages');
    }
};
