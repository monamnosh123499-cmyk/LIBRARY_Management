<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $locale = $this->resolveLocale($request, $request->query('locale'));
        $fallbackLocale = $locale === 'ar' ? 'en' : 'ar';

        $favorites = $user->favorites()
            ->with(['translations', 'categories.translations'])
            ->latest('favorites.created_at')
            ->get()
            ->map(function (Book $book) use ($locale, $fallbackLocale) {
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
                    'categories'  => $book->categories->map(function ($cat) use ($locale, $fallbackLocale) {
                        $catTranslation = $cat->translation($locale) ?? $cat->translation($fallbackLocale);

                        return [
                            'id'          => $cat->id,
                            'parent_id'   => $cat->parent_id,
                            'name'        => $catTranslation?->name,
                            'locale_used' => $catTranslation?->locale,
                        ];
                    })->values(),
                ];
            });

        return response()->json([
            'status'  => true,
            'locale'  => $locale,
            'message' => 'Favorites retrieved successfully',
            'data'    => $favorites,
        ], 200);
    }

    //_______________________________________________________________________

    public function toggle(Request $request, Book $book): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $book) {
            $exists = DB::table('favorites')
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->exists();

            if ($exists) {
                DB::table('favorites')
                    ->where('user_id', $user->id)
                    ->where('book_id', $book->id)
                    ->delete();

                return response()->json([
                    'status'      => true,
                    'message'     => 'Book Removed From Favorites',
                    'is_favorite' => false,
                    'book_id'     => $book->id,
                ], 200);
            }

            DB::table('favorites')->insert([
                'user_id'    => $user->id,
                'book_id'    => $book->id,
                'created_at' => now(),
            ]);

            return response()->json([
                'status'      => true,
                'message'     => 'Book Added To Favorites',
                'is_favorite' => true,
                'book_id'     => $book->id,
            ], 201);
        });
    }

    private function resolveLocale(Request $request, ?string $explicitLocale = null): string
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
}
