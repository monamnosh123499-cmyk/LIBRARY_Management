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
        Schema::table('password_reset_codes', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->string('type')->default('reset')->after('phone');
            $table->unique(['phone', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('password_reset_codes', function (Blueprint $table) {
            $table->dropUnique(['phone', 'type']);
            $table->dropColumn('type');
            $table->unique('phone');
        });
    }
};
