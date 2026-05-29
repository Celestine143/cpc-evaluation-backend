<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('evaluations', function (Blueprint $table) {
            // Check if columns exist before adding them
            if (!Schema::hasColumn('evaluations', 'teacher_id')) {
                $table->unsignedBigInteger('teacher_id')->after('id');
            }
            if (!Schema::hasColumn('evaluations', 'evaluator_id')) {
                $table->unsignedBigInteger('evaluator_id')->after('teacher_id');
            }
            if (!Schema::hasColumn('evaluations', 'evaluator_name')) {
                $table->string('evaluator_name')->nullable()->after('comments');
            }
        });
    }

    public function down()
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn(['teacher_id', 'evaluator_id', 'evaluator_name']);
        });
    }
};