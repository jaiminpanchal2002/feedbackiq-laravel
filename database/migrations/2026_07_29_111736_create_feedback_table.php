<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->enum('source', ['review', 'support', 'survey', 'nps']);
            $table->text('content');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('external_id')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->enum('status', ['pending', 'classified', 'failed'])->default('pending');
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])->nullable();
            $table->unsignedTinyInteger('urgency')->nullable();
            $table->string('summary')->nullable();
            $table->timestamp('classified_at')->nullable();
            $table->text('failure_reason')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'project_id', 'status']);
            $table->index(['company_id', 'created_at']);
            $table->index(['company_id', 'urgency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
