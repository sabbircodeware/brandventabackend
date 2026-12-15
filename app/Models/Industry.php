<?php

namespace App\Models;

use App\Concerns\CachesContent;
use App\Concerns\HasCreator;
use App\Concerns\HasPairedPage;
use App\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Industry extends Model
{
    // HasSlug before HasPairedPage: the record must own its slug first, or its page takes it and the record gets "-2".
    use CachesContent, HasCreator, HasFactory, HasPairedPage, HasSlug, HasTranslations, SoftDeletes;

    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'name', 'description', 'slug', 'featured_image', 'status', 'sort_order', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function pageType(): string
    {
        return 'industry';
    }

    public function pageForeignKey(): string
    {
        return 'industry_id';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
