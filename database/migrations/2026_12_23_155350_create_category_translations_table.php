<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['category_id', 'locale']);
        });

        // Preserve old category names/descriptions before the legacy columns are removed.
        if (Schema::hasColumn('categories', 'name')) {
            DB::table('categories')->whereNotNull('name')->orderBy('id')->chunk(200, function ($categories) {
                foreach ($categories as $category) {
                    DB::table('category_translations')->updateOrInsert(
                        ['category_id' => $category->id, 'locale' => 'ar'],
                        [
                            'name' => $category->name,
                            'description' => Schema::hasColumn('categories', 'description') ? ($category->description ?? null) : null,
                            'created_at' => $category->created_at ?? now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_translations');
    }
};
