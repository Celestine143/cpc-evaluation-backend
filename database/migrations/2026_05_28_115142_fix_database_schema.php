<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. Ensure the evaluations table has the correct columns
        Schema::table('evaluations', function (Blueprint $table) {
            // Check if column exists before adding to prevent errors
            if (!Schema::hasColumn('evaluations', 'evaluator_id')) $table->unsignedBigInteger('evaluator_id');
            if (!Schema::hasColumn('evaluations', 'teacher_id')) $table->unsignedBigInteger('teacher_id');
            if (!Schema::hasColumn('evaluations', 'type')) $table->string('type');
            if (!Schema::hasColumn('evaluations', 'average_score')) $table->integer('average_score');
            if (!Schema::hasColumn('evaluations', 'comments')) $table->text('comments')->nullable();
            if (!Schema::hasColumn('evaluations', 'evaluator_name')) $table->string('evaluator_name');
        });
    }

    public function down()
    {
        // Add down logic if needed
    }
};