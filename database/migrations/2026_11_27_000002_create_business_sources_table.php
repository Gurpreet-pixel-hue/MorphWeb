<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('type', 32)->index();
            $table->string('platform', 32)->nullable();
            $table->string('label');
            $table->text('url')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->string('file_role', 32)->nullable();
            $table->string('scrape_status', 32)->default('pending');
            $table->text('scrape_note')->nullable();
            $table->longText('raw_content')->nullable();
            $table->json('extracted_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_sources');
    }
};
