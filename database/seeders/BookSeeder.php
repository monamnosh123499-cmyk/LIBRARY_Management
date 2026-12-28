<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [
                'programming' => ['ar' => 'برمجة', 'en' => 'Programming'],
                'databases' => ['ar' => 'قواعد بيانات', 'en' => 'Databases'],
                'novels' => ['ar' => 'روايات', 'en' => 'Novels'],
            ];

            $categoryModels = [];
            foreach ($categories as $key => $names) {
                $arabic = Category::query()
                    ->whereHas('translations', fn ($q) => $q->where('locale', 'ar')->where('name', $names['ar']))
                    ->first();
                $category = $arabic ?? Category::create(['parent_id' => null]);
                foreach ($names as $locale => $name) {
                    $category->translations()->updateOrCreate(
                        ['locale' => $locale],
                        ['name' => $name]
                    );
                }
                $categoryModels[$key] = $category;
            }

            $books = [
                [
                    'ar' => ['name' => 'أساسيات لارفيل', 'author' => 'أحمد محمود', 'description' => 'مدخل عملي لتطوير التطبيقات وواجهات البرمجة باستخدام إطار عمل لارفيل.'],
                    'en' => ['name' => 'Laravel Fundamentals', 'author' => 'Ahmed Mahmoud', 'description' => 'A practical introduction to building applications and APIs with Laravel.'],
                    'price' => 15.00, 'quantity' => 10, 'categories' => ['programming'],
                ],
                [
                    'ar' => ['name' => 'تصميم قواعد البيانات العلائقية', 'author' => 'سارة العلي', 'description' => 'شرح مفصل للجداول والمفاتيح والعلاقات وتحسين الاستعلامات.'],
                    'en' => ['name' => 'Relational Database Design', 'author' => 'Sara Al Ali', 'description' => 'An introduction to tables, keys, relationships, and query optimization.'],
                    'price' => 12.50, 'quantity' => 7, 'categories' => ['programming', 'databases'],
                ],
                [
                    'ar' => ['name' => 'مرافئ الذاكرة', 'author' => 'ليلى حسن', 'description' => 'رواية اجتماعية معاصرة تستعرض مواقف إنسانية متنوعة.'],
                    'en' => ['name' => 'Harbors of Memory', 'author' => 'Layla Hassan', 'description' => 'A contemporary social novel exploring a range of human experiences.'],
                    'price' => 8.00, 'quantity' => 5, 'categories' => ['novels'],
                ],
            ];

            foreach ($books as $data) {
                $arabicName = $data['ar']['name'];
                $translation = BookTranslation::query()
                    ->where('locale', 'ar')
                    ->where('name', $arabicName)
                    ->first();

                $book = $translation?->book ?? Book::create([
                    'price' => $data['price'],
                    'quantity' => $data['quantity'],
                    'image_path' => null,
                ]);

                $book->update([
                    'price' => $data['price'],
                    'quantity' => $book->wasRecentlyCreated ? $data['quantity'] : $book->quantity,
                ]);

                foreach (['ar', 'en'] as $locale) {
                    $book->translations()->updateOrCreate(
                        ['locale' => $locale],
                        $data[$locale]
                    );
                }

                $book->categories()->syncWithoutDetaching(
                    collect($data['categories'])->map(fn ($key) => $categoryModels[$key]->id)->all()
                );
            }
        });
    }
}
