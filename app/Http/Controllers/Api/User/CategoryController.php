<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $locale = $this->resolveLocale($request, $validated['locale'] ?? null);

        $query = Category::with(['parent.translations', 'children.translations', 'translations'])
            ->withCount('children');

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->whereHas('translations', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $categories = $query->get()
            ->sortBy(fn (Category $cat) => $cat->translation($locale)?->name ?? '')
            ->values()
            ->map(fn (Category $cat) => $this->formatCategory($cat, $locale));

        return response()->json(['status' => true, 'data' => $categories], 200);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $locale = $this->resolveLocale($request, $request->query('locale'));
        $category = Category::with(['parent.translations', 'children.translations', 'translations'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $this->formatCategory($category, $locale),
        ]);
    }

    public function books(Request $request, $id): JsonResponse
    {
        $locale = $this->resolveLocale($request, $request->query('locale'));
        $category = Category::with('translations')->findOrFail($id);

        $books = $category->books()
            ->with(['categories.translations', 'translations'])
            ->get()
            ->map(function ($book) use ($locale) {
                $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';
                $translation = $book->translation($locale) ?? $book->translation($fallbackLocale);

                return [
                    'id'          => $book->id,
                    'name'        => $translation?->name,
                    'author'      => $translation?->author,
                    'description' => $translation?->description,
                    'locale_used' => $translation?->locale,
                    'price'       => $book->price,
                    'quantity'    => $book->quantity,
                    'image_path'  => $book->image_path,
                    'categories'  => $book->categories->map(fn ($cat) => [
                        'id'   => $cat->id,
                        'name' => $cat->translation($locale)?->name ?? $cat->translation($fallbackLocale)?->name,
                    ])->values(),
                ];
            });

        return response()->json([
            'status' => true,
            'data'   => [
                'category' => $this->formatCategory($category, $locale),
                'books'    => $books,
            ],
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

    private function formatCategory(Category $category, string $locale): array
    {
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';
        $translation = $category->translation($locale) ?? $category->translation($fallbackLocale);

        return [
            'id'             => $category->id,
            'parent_id'      => $category->parent_id,
            'name'           => $translation?->name,
            'locale_used'    => $translation?->locale,
            'children_count' => $category->children_count ?? $category->children->count(),
            'parent'         => $category->parent ? [
                'id'   => $category->parent->id,
                'name' => $category->parent->translation($locale)?->name ?? $category->parent->translation($fallbackLocale)?->name,
            ] : null,
            'children'       => $category->children->map(fn (Category $child) => [
                'id'        => $child->id,
                'parent_id' => $child->parent_id,
                'name'      => $child->translation($locale)?->name ?? $child->translation($fallbackLocale)?->name,
            ])->values(),
            'created_at'     => $category->created_at,
            'updated_at'     => $category->updated_at,
        ];
    }
}
