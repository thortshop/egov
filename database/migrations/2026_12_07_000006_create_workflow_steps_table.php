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
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnDelete();
            $table->integer('step_order');
            $table->string('name');
            $table->string('role_required');
            $table->integer('sla_hours');
            $table->string('legal_basis')->nullable();
            $table->string('source_document')->nullable();
            $table->boolean('is_assumption')->default(false);
            $table->timestamps();

            $table->unique(['service_id', 'step_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_steps');
    }
};
