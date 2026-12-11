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
        Schema::create('marriage_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('citizen_id')->constrained('citizens')->restrictOnDelete();
            $table->string('groom_name');
            $table->string('bride_name');
            $table->date('wedding_date')->nullable();
            $table->decimal('dowry_amount', 15, 2);
            $table->string('status')->default(config('marriages.initial_status'))->index();
            $table->timestamp('documents_verified_at')->nullable();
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
        Schema::dropIfExists('marriage_applications');
    }
};
