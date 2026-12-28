<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $query = Category::with(['parent.translations', 'children.translations', 'translations'])
            ->withCount('books')
            ->withCount('children');

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->whereHas('translations', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $categories = $query->get()->sortBy(function (Category $category) use ($locale, $fallbackLocale) {
            return $category->translation($locale)?->name
                ?? $category->translation($fallbackLocale)?->name
                ?? '';
        })->values();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $category = Category::create([
                'parent_id' => $validated['parent_id'] ?? null,
            ]);

            foreach (['ar', 'en'] as $locale) {
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $validated['translations'][$locale]['name'],
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.categories.index')
            ->with('Success', 'The Category Has Been Saved Successfully');
    }

    public function update(UpdateCategoryRequest $request, int $id): RedirectResponse
    {
        $validated = $request->validated();
        $category = Category::findOrFail($id);

        DB::transaction(function () use ($category, $validated) {
            $category->update([
                'parent_id' => $validated['parent_id'] ?? null,
            ]);

            foreach (['ar', 'en'] as $locale) {
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $validated['translations'][$locale]['name'],
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.categories.index')
            ->with('Success', 'The Category Has Been Updated Successfully');
    }

    public function destroy(int $id): RedirectResponse
    {
        $category = Category::withCount(['children', 'books'])->findOrFail($id);
        $isRtl = app()->getLocale() === 'ar';

        if ($category->children_count > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with('Failed', $isRtl
                    ? 'لا يمكن حذف هذا التصنيف لأنه يحتوي على تصنيفات فرعية. احذف أو انقل التصنيفات الفرعية أولاً.'
                    : 'Sorry! You cannot delete this category because it has subcategories.');
        }

        $hadBooks = $category->books_count > 0;

        DB::transaction(function () use ($category) {
            $category->books()->detach();
            $category->delete();
        });

        $message = $hadBooks
            ? ($isRtl
                ? 'تم حذف التصنيف وفصل ربط الكتب المرتبطة به بنجاح (الكتب بقيت محفوظة).'
                : 'The category has been deleted and linked books were unlinked (books were kept).')
            : ($isRtl
                ? 'تم حذف التصنيف بنجاح.'
                : 'The category has been deleted successfully.');

        return redirect()
            ->route('admin.categories.index')
            ->with('Success', $message);
    }

    public function create(): View
    {
        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $parentCategories = Category::whereNull('parent_id')
            ->with('translations')
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name
                ?? $cat->translation($fallbackLocale)?->name
                ?? '')
            ->values();

        return view('admin.categories.create', compact('parentCategories'));
    }

    public function edit(int $id): View
    {
        $locale = app()->getLocale();
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $category = Category::with('translations')->findOrFail($id);
        $parentCategories = Category::whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->with('translations')
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name
                ?? $cat->translation($fallbackLocale)?->name
                ?? '')
            ->values();

        return view('admin.categories.edit', compact('category', 'parentCategories'));
    }
}
