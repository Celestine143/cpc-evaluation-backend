<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            // This modifies the existing column to be nullable
            $table->decimal('average_score', 3, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            // Revert back to not nullable if necessary
            $table->decimal('average_score', 3, 2)->nullable(false)->change();
        });
    }
};