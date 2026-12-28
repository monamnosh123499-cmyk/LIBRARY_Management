<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['name', 'author', 'description'],
            fn (string $column) => Schema::hasColumn('books', $column)
        ));

        if ($columns !== []) {
            Schema::table('books', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'name')) $table->string('name')->nullable();
            if (!Schema::hasColumn('books', 'author')) $table->string('author')->nullable();
            if (!Schema::hasColumn('books', 'description')) $table->text('description')->nullable();
        });
    }
};
