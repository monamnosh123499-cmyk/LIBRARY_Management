<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['parent_id'];

    // relationship MANY TO MANY
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_category');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class);
    }

    public function translation(?string $locale = null): ?CategoryTranslation
    {
        $targetLocale = $locale ?? app()->getLocale();
        $fallbackLocale = $targetLocale === 'ar' ? 'en' : 'ar';

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $targetLocale)
                ?? $this->translations->firstWhere('locale', $fallbackLocale)
                ?? $this->translations->first();
        }

        return $this->translations()->where('locale', $targetLocale)->first()
            ?? $this->translations()->where('locale', $fallbackLocale)->first()
            ?? $this->translations()->first();
    }
}
