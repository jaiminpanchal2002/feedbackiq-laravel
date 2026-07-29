<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_rollups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->unsignedInteger('total_feedback')->default(0);
            $table->decimal('avg_urgency', 3, 2)->nullable();
            $table->json('sentiment_breakdown');
            $table->json('top_themes');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['company_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_rollups');
    }
};
