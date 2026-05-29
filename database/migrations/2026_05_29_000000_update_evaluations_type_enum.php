<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First, change the column to a string temporarily
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('type')->change();
        });
        
        // Then, update existing 'peer' records to 'teacher'
        DB::table('evaluations')->where('type', 'peer')->update(['type' => 'teacher']);
        
        // Then, update to the new enum
        Schema::table('evaluations', function (Blueprint $table) {
            $table->enum('type', ['teacher', 'student'])->default('student')->change();
        });
    }

    public function down(): void
    {
        // Revert back - change to string first
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('type')->change();
        });
        
        // Update records
        DB::table('evaluations')->where('type', 'teacher')->update(['type' => 'peer']);
        
        // Change back to original enum
        Schema::table('evaluations', function (Blueprint $table) {
            $table->enum('type', ['peer', 'student'])->default('student')->change();
        });
    }
};
