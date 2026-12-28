<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search'             => ['nullable', 'string', 'max:100'],
            'parent_category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'category_id'        => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
        ]);

        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $query = Book::with(['categories.translations', 'translations'])->latest();

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->whereHas('translations', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['category_id'])) {
            $categoryId = (int) $validated['category_id'];
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        } elseif (!empty($validated['parent_category_id'])) {
            $parentId = (int) $validated['parent_category_id'];
            $childIds = Category::where('parent_id', $parentId)->pluck('id')->all();
            $targetIds = array_merge([$parentId], $childIds);

            $query->whereHas('categories', function ($q) use ($targetIds) {
                $q->whereIn('categories.id', $targetIds);
            });
        }

        $books = $query->get();

        $mainCategories = Category::whereNull('parent_id')
            ->with(['translations', 'children.translations'])
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name
                ?? $cat->translation($fallbackLocale)?->name
                ?? '')
            ->values();

        $mainCategoriesPayload = $mainCategories->map(function (Category $cat) use ($locale, $fallbackLocale) {
            return [
                'id'       => $cat->id,
                'name'     => $cat->translation($locale)?->name
                    ?? $cat->translation($fallbackLocale)?->name
                    ?? '',
                'children' => $cat->children->map(function (Category $child) use ($locale, $fallbackLocale) {
                    return [
                        'id'   => $child->id,
                        'name' => $child->translation($locale)?->name
                            ?? $child->translation($fallbackLocale)?->name
                            ?? '',
                    ];
                })->values(),
            ];
        })->values();

        return view('admin.books.index', compact('books', 'mainCategories', 'mainCategoriesPayload'));
    }

    //____________________ تحضير نموذج الاضافة______________________________________________________
    public function create(): View
    {
        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $categories = Category::with(['parent.translations', 'translations'])
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name
                ?? $cat->translation($fallbackLocale)?->name
                ?? '')
            ->values();

        return view('admin.books.create', compact('categories'));
    }

    //___________________________________ اضافة كتاب جديد________________________________________
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $translations = $validated['translations'];
        $categoryIds = $validated['category_ids'] ?? [];

        $bookData = collect($validated)
            ->except(['translations', 'category_ids'])
            ->all();

        if ($request->hasFile('image_path')) {
            $bookData['image_path'] = $request->file('image_path')
                ->store('books/images', 'public');
        }

        $book = DB::transaction(function () use ($bookData, $translations, $categoryIds) {
            $book = Book::create($bookData);

            foreach ($translations as $locale => $data) {
                $book->translations()->create([
                    'locale'      => $locale,
                    'name'        => $data['name'],
                    'author'      => $data['author'],
                    'description' => $data['description'] ?? null,
                ]);
            }

            if (!empty($categoryIds)) {
                $book->categories()->attach($categoryIds);
            }

            return $book;
        });

        $book->load(['categories', 'translations']);

        return redirect()->route('admin.books.index')
            ->with('Success', 'The Book Has Been Created Successfully');
    }

    //____________________________________  تحضير نموذج التعديل_____________________________________________
    public function edit($id): View
    {
        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $book = Book::with(['categories.translations', 'translations'])->findOrFail($id);
        $categories = Category::with(['parent.translations', 'translations'])
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name
                ?? $cat->translation($fallbackLocale)?->name
                ?? '')
            ->values();

        return view('admin.books.edit', compact('book', 'categories'));
    }

    //_______________________________________ تعديل على الكتاب ___________________________________________
    public function update(UpdateBookRequest $request, int $id): RedirectResponse
    {
        $validated = $request->validated();
        $book = Book::findOrFail($id);
        $translations = $validated['translations'] ?? [];

        $bookData = collect($validated)
            ->except(['translations', 'category_ids'])
            ->all();

        $oldImagePath = $book->image_path;
        $newImagePath = null;

        if ($request->hasFile('image_path')) {
            $newImagePath = $request->file('image_path')->store('books/images', 'public');
            $bookData['image_path'] = $newImagePath;
        }

        DB::transaction(function () use ($book, $bookData, $translations, $validated) {
            $book->update($bookData);

            foreach ($translations as $locale => $data) {
                $book->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name'        => $data['name'],
                        'author'      => $data['author'],
                        'description' => $data['description'] ?? null,
                    ]
                );
            }

            if (array_key_exists('category_ids', $validated)) {
                $book->categories()->sync($validated['category_ids']);
            }
        });

        if ($newImagePath) {
            $this->deleteLocalImage($oldImagePath);
        }

        return redirect()->route('admin.books.index')
            ->with('Success', 'The Book Has Been Updated Successfully');
    }

    //_________________________________________________________________________
    public function destroy(int $id): RedirectResponse
    {
        $book = Book::findOrFail($id);
        $this->deleteLocalImage($book->image_path);

        $book->delete();
        return redirect()->route('admin.books.index')
            ->with('Success', 'The Book Has Been Destroyed Successfully');
    }

    //__________________________________  حذف الصورة بامان_____________________________________
    private function deleteLocalImage(?string $path): void
    {
        if (!$path) {
            return;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }
        $cleaned = preg_replace('#^/?storage/#', '', $path) ?? $path;
        $normalizedPath = ltrim($cleaned, '/');
        if (Storage::disk('public')->exists($normalizedPath)) {
            Storage::disk('public')->delete($normalizedPath);
        }
    }
}
