<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search'             => ['nullable', 'string', 'max:100'],
            'parent_category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'category_id'        => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'locale'             => ['nullable', 'in:ar,en'],
        ]);

        $locale = $this->resolveLocale($request, $validated['locale'] ?? null);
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

        $books = $query->get()->map(fn (Book $book) => $this->formatBook($book, $locale));

        $mainCategories = Category::whereNull('parent_id')
            ->with(['translations', 'children.translations'])
            ->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name ?? $cat->translation($fallbackLocale)?->name ?? '')
            ->values()
            ->map(function (Category $cat) use ($locale, $fallbackLocale) {
                $catTranslation = $cat->translation($locale) ?? $cat->translation($fallbackLocale);

                return [
                    'id'          => $cat->id,
                    'parent_id'   => $cat->parent_id,
                    'name'        => $catTranslation?->name,
                    'locale_used' => $catTranslation?->locale,
                    'children'    => $cat->children
                        ->sortBy(fn (Category $child) => $child->translation($locale)?->name ?? $child->translation($fallbackLocale)?->name ?? '')
                        ->values()
                        ->map(function (Category $child) use ($locale, $fallbackLocale) {
                            $childTranslation = $child->translation($locale) ?? $child->translation($fallbackLocale);

                            return [
                                'id'          => $child->id,
                                'parent_id'   => $child->parent_id,
                                'name'        => $childTranslation?->name,
                                'locale_used' => $childTranslation?->locale,
                            ];
                        }),
                ];
            });

        return response()->json([
            'status'          => true,
            'locale'          => $locale,
            'data'            => $books,
            'main_categories' => $mainCategories,
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $locale = $this->resolveLocale($request, $request->query('locale'));

        $book = Book::with(['categories.translations', 'translations'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'locale' => $locale,
            'data'   => $this->formatBook($book, $locale),
        ], 200);
    }

    private function resolveLocale(Request $request, ?string $explicitLocale): string
    {
        if (in_array($explicitLocale, ['ar', 'en'], true)) {
            return $explicitLocale;
        }

        $headerLocale = strtolower(substr((string) $request->header('Accept-Language', ''), 0, 2));
        if (in_array($headerLocale, ['ar', 'en'], true)) {
            return $headerLocale;
        }

        return in_array(app()->getLocale(), ['ar', 'en'], true) ? app()->getLocale() : 'ar';
    }

    private function formatBook(Book $book, string $locale): array
    {
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';
        $translation = $book->translation($locale) ?? $book->translation($fallbackLocale);

        return [
            'id'           => $book->id,
            'name'         => $translation?->name,
            'author'       => $translation?->author,
            'description'  => $translation?->description,
            'locale_used'  => $translation?->locale,
            'price'        => $book->price,
            'quantity'     => $book->quantity,
            'image_path'   => $book->image_path,
            'categories'   => $book->categories->map(function (Category $cat) use ($locale, $fallbackLocale) {
                $catTranslation = $cat->translation($locale) ?? $cat->translation($fallbackLocale);

                return [
                    'id'          => $cat->id,
                    'parent_id'   => $cat->parent_id,
                    'name'        => $catTranslation?->name,
                    'locale_used' => $catTranslation?->locale,
                ];
            })->values(),
            'translations' => $book->translations->keyBy('locale'),
            'created_at'   => $book->created_at,
            'updated_at'   => $book->updated_at,
        ];
    }
}
