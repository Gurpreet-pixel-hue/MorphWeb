<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disambiguation_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('category')->nullable();
            $table->string('phone_snippet')->nullable();
            $table->text('summary')->nullable();
            $table->text('source_url')->nullable();
            $table->decimal('confidence', 3, 2)->default(0.50);
            $table->boolean('is_selected')->default(false);
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disambiguation_candidates');
    }
};
