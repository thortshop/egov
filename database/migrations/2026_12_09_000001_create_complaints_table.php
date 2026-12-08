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
        Schema::create('complaints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('citizen_id')->constrained('citizens')->restrictOnDelete();
            $table->foreignUuid('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('category', 100);
            $table->string('status')->default(config('complaints.initial_status'))->index();
            $table->text('response_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('legal_basis');
            $table->string('source_document');
            $table->boolean('is_assumption')->default(true);
            $table->text('assumption_note');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
