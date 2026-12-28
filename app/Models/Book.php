<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = [
        'name',
        'author',
        'description',
        'price',
        'quantity',
        'image_path'];
        protected function casts():array
        {
            return [
                'price'=>'decimal:2',
                'quantity'=>'integer',
            ];
        }
        public function categories(): BelongsToMany
        {
            return $this->belongsToMany(Category::class,'book_category');
        }
        public function orderItems(): HasMany
        {
            return $this->hasMany(OrderItem::class);
        }
        public function favoritedBy():BelongsToMany
        {
            return $this->belongsToMany(User::class,'favorites')->withPivot('created_at');
        }
        public function translations()
{
    return $this->hasMany(BookTranslation::class);
}



public function translation(?string $locale = null): ?BookTranslation
{
    $locale = $locale ?? app()->getLocale();

    return $this->translations->firstWhere('locale', $locale)
        ?? $this->translations->firstWhere('locale', 'en')
        ?? $this->translations->firstWhere('locale', 'ar')
        ?? $this->translations->first();
}
}
