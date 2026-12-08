<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_objects', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('citizen_id')->constrained('citizens')->restrictOnDelete();
            $table->text('address');
            $table->decimal('land_area', 12, 2);
            $table->decimal('building_area', 12, 2);
            $table->decimal('njop_value', 18, 2);
            $table->boolean('is_assumption')->default(true);
            $table->text('assumption_note');
            $table->timestamps();
        });

        Schema::create('tax_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_object_id')->constrained('tax_objects')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->date('due_date');
            $table->string('status')->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('legal_basis');
            $table->string('source_document');
            $table->boolean('is_assumption')->default(true);
            $table->text('assumption_note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_bills');
        Schema::dropIfExists('tax_objects');
    }
};
