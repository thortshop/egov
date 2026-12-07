<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnDelete();
            $table->foreignUuid('service_requirement_id')
                ->constrained('service_requirements')
                ->cascadeOnDelete();
            $table->string('file_path');
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->unique(['application_id', 'service_requirement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};
