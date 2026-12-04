<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->unsignedInteger('no_soal')->nullable();
            $table->string('kode_bab')->nullable();
            $table->string('level_kognitif', 100)->nullable();
            $table->text('pembahasan')->nullable();
            $table->index(['question_package_id', 'no_soal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['question_package_id', 'no_soal']);
            $table->dropColumn(['no_soal', 'kode_bab', 'level_kognitif', 'pembahasan']);
        });
    }
};
