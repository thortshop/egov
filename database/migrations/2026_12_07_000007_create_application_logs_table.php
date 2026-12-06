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
        Schema::create('application_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnDelete();
            $table->foreignUuid('workflow_step_id')
                ->constrained('workflow_steps')
                ->cascadeOnDelete();
            $table->foreignUuid('actor_id')
                ->constrained('positions')
                ->restrictOnDelete();
            $table->string('action')->index();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_logs');
    }
};
