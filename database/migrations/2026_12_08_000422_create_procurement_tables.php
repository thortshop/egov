<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('npwp')->unique();
            $table->string('legal_basis')->nullable();
            $table->string('source_document')->nullable();
            $table->boolean('is_assumption')->default(true);
            $table->text('assumption_note')->nullable();
            $table->timestamps();
        });

        Schema::create('procurement_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->decimal('pagu_anggaran', 18, 2);
            $table->decimal('hps', 18, 2);
            $table->string('status')->default('draft')->index();
            $table->foreignId('winner_vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->text('kak');
            $table->string('fraud_flag')->nullable();
            $table->string('legal_basis');
            $table->string('source_document');
            $table->boolean('is_assumption')->default(false);
            $table->text('assumption_note')->nullable();
            $table->timestamps();
        });

        Schema::create('procurement_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('procurement_packages')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->decimal('offered_price', 18, 2);
            $table->boolean('is_valid');
            $table->string('fraud_flag')->nullable();
            $table->string('legal_basis');
            $table->string('source_document')->nullable();
            $table->boolean('is_assumption')->default(true);
            $table->text('assumption_note')->nullable();
            $table->timestamps();
            $table->unique(['package_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_bids');
        Schema::dropIfExists('procurement_packages');
        Schema::dropIfExists('vendors');
    }
};
