<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('fact_key', 64)->index();
            $table->string('label');
            $table->json('value_json');
            $table->text('display_value');
            $table->foreignId('source_id')->nullable()->constrained('business_sources')->nullOnDelete();
            $table->string('source_label');
            $table->text('source_url')->nullable();
            $table->decimal('confidence', 3, 2)->default(0.80);
            $table->string('verification_status', 32)->default('verified')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};
