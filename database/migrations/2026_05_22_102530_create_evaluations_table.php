<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('evaluations');

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();

            // Plain integer — no FK constraint to avoid ordering issues
            // The relationship is handled at the application/model level
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('evaluator_id');

            $table->string('evaluator_name');
            $table->enum('type', ['peer', 'student'])->default('student');
            $table->integer('rating')->default(0);
            $table->decimal('average_score', 5, 2)->nullable();
            $table->text('comments')->nullable();

            // Individual criterion scores
            $table->integer('respect')->nullable();
            $table->integer('communication')->nullable();
            $table->integer('leadership')->nullable();

            $table->timestamps();

            // One evaluation per student per teacher
            $table->unique(['teacher_id', 'evaluator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};