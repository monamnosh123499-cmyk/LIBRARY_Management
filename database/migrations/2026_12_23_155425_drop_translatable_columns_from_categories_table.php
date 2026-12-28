<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['name', 'description'],
            fn (string $column) => Schema::hasColumn('categories', $column)
        ));

        if ($columns !== []) {
            Schema::table('categories', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'name')) $table->string('name')->nullable();
            if (!Schema::hasColumn('categories', 'description')) $table->text('description')->nullable();
        });
    }
};
