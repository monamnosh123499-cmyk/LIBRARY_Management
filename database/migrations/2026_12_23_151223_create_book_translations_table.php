<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name');
            $table->string('author');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['book_id', 'locale']);
            $table->index('locale');
        });

        // Preserve the old single-language catalogue when upgrading an existing database.
        if (Schema::hasColumn('books', 'name')) {
            DB::table('books')->whereNotNull('name')->orderBy('id')->chunk(200, function ($books) {
                foreach ($books as $book) {
                    DB::table('book_translations')->updateOrInsert(
                        ['book_id' => $book->id, 'locale' => 'ar'],
                        [
                            'name' => $book->name,
                            'author' => Schema::hasColumn('books', 'author') ? ($book->author ?? '') : '',
                            'description' => Schema::hasColumn('books', 'description') ? ($book->description ?? null) : null,
                            'created_at' => $book->created_at ?? now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_translations');
    }
};
